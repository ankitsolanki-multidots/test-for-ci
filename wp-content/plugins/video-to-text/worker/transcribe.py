#!/usr/bin/env python3
"""Local OpenAI Whisper worker for the WordPress Video to Text plugin."""

from __future__ import annotations

import importlib
import json
import os
import sys
import threading
import time
import traceback
import types
from datetime import datetime, timezone
from pathlib import Path

PLUGIN_DIR = Path(__file__).resolve().parent.parent
WP_ROOT = PLUGIN_DIR.parents[2]
QUEUE_DIR = WP_ROOT / "wp-content" / "uploads" / "vtt-jobs"
HEARTBEAT = QUEUE_DIR / "worker-heartbeat.json"

HEARTBEAT_INTERVAL = 5.0
PROGRESS_INTERVAL = 2.0

ALLOWED_MODELS = {
    "tiny",
    "base",
    "small",
    "medium",
    "large-v1",
    "large-v2",
    "large-v3",
    "large-v3-turbo",
    "turbo",
}


def utc_now() -> str:
    return datetime.now(timezone.utc).isoformat()


def atomic_write(path: Path, data: dict) -> None:
    tmp = path.with_suffix(path.suffix + ".tmp")
    tmp.write_text(json.dumps(data, ensure_ascii=False, indent=2), encoding="utf-8")
    tmp.replace(path)


def load_job(path: Path) -> dict | None:
    try:
        return json.loads(path.read_text(encoding="utf-8"))
    except (OSError, json.JSONDecodeError):
        return None


class Heartbeat(threading.Thread):
    """Keeps beating on its own thread so long transcriptions never look stale."""

    def __init__(self, device: str):
        super().__init__(daemon=True)
        self.device = device
        self.status = "starting"
        self._stop = threading.Event()

    def beat(self, status: str | None = None) -> None:
        if status is not None:
            self.status = status
        QUEUE_DIR.mkdir(parents=True, exist_ok=True)
        atomic_write(
            HEARTBEAT,
            {
                "status": self.status,
                "device": self.device,
                "pid": os.getpid(),
                "updated_at": utc_now(),
            },
        )

    def run(self) -> None:
        while not self._stop.wait(HEARTBEAT_INTERVAL):
            try:
                self.beat()
            except OSError:
                pass

    def stop(self) -> None:
        self._stop.set()


def another_worker_alive() -> int | None:
    if not HEARTBEAT.exists():
        return None

    try:
        data = json.loads(HEARTBEAT.read_text(encoding="utf-8"))
    except (OSError, json.JSONDecodeError):
        return None

    pid = data.get("pid")
    if not isinstance(pid, int) or pid == os.getpid():
        return None

    try:
        os.kill(pid, 0)
    except OSError:
        return None

    return pid


def requeue_orphans() -> None:
    """A job left mid-flight by a killed worker would otherwise hang forever."""
    for job_file in sorted(QUEUE_DIR.glob("*/job.json")):
        job = load_job(job_file)
        if not job or job.get("status") != "processing":
            continue
        job["status"] = "queued"
        job["progress"] = 0
        job["message"] = "Worker restarted — job put back in the queue."
        atomic_write(job_file, job)
        print(f"Re-queued interrupted job {job.get('id')}", flush=True)


def install_progress_hook(on_progress) -> None:
    # whisper/__init__.py rebinds the name "transcribe" to the function, so the
    # submodule has to be pulled from the module registry rather than by attribute.
    whisper_transcribe = importlib.import_module("whisper.transcribe")

    real_tqdm = getattr(whisper_transcribe, "_vtt_real_tqdm", whisper_transcribe.tqdm)
    whisper_transcribe._vtt_real_tqdm = real_tqdm

    class ProgressBar(real_tqdm.tqdm):
        def update(self, n=1):
            super().update(n)
            if self.total:
                on_progress(self.n, self.total)

    whisper_transcribe.tqdm = types.SimpleNamespace(tqdm=ProgressBar)


def transcribe(
    source: Path, model_name: str, language: str, device: str, on_progress=None
) -> dict:
    import whisper

    if on_progress is not None:
        install_progress_hook(on_progress)

    model = whisper.load_model(model_name, device=device)
    kwargs = {
        "fp16": False,
        "task": "transcribe",
        "verbose": False,
        "beam_size": 5,
        # On Gujarati audio Whisper otherwise feeds its own output back in and
        # drifts into repeated or wrong-script hallucinations.
        "condition_on_previous_text": False,
        "compression_ratio_threshold": 2.4,
        "no_speech_threshold": 0.6,
    }
    if language:
        kwargs["language"] = language

    result = model.transcribe(str(source), **kwargs)
    segments = []
    for seg in result.get("segments") or []:
        segments.append(
            {
                "start": float(seg.get("start") or 0),
                "end": float(seg.get("end") or 0),
                "text": (seg.get("text") or "").strip(),
            }
        )
    return {
        "text": (result.get("text") or "").strip(),
        "segments": segments,
        "detected_language": result.get("language") or language,
    }


def process_job(job_file: Path, heartbeat: Heartbeat) -> None:
    job = load_job(job_file)
    if not job or job.get("status") != "queued":
        return

    job_dir = job_file.parent
    source_name = job.get("source") or ""
    source = job_dir / source_name
    if not source.exists():
        job["status"] = "error"
        job["error"] = "Uploaded video file is missing."
        job["message"] = job["error"]
        atomic_write(job_file, job)
        return

    model_name = job.get("model") or "small"
    if model_name not in ALLOWED_MODELS:
        model_name = "small"
    language = job.get("language") if job.get("language") is not None else "gu"

    job["status"] = "processing"
    job["progress"] = 0
    job["message"] = f"Loading Whisper model “{model_name}”…"
    atomic_write(job_file, job)
    heartbeat.beat("processing")

    last_write = 0.0

    def on_progress(done: int, total: int) -> None:
        nonlocal last_write
        now = time.monotonic()
        if now - last_write < PROGRESS_INTERVAL and done < total:
            return
        last_write = now
        percent = int(done * 100 / total) if total else 0
        job["progress"] = percent
        job["message"] = f"Transcribing with Whisper ({model_name})… {percent}%"
        atomic_write(job_file, job)

    try:
        out = transcribe(source, model_name, language, heartbeat.device, on_progress)
        job["status"] = "done"
        job["progress"] = 100
        job["text"] = out["text"]
        job["segments"] = out["segments"]
        job["detected_language"] = out["detected_language"]
        job["message"] = "Transcription ready"
        job["finished_at"] = utc_now()
        job["error"] = ""
    except Exception as exc:
        job["status"] = "error"
        job["error"] = str(exc)
        job["message"] = str(exc)
        job["trace"] = traceback.format_exc()
    atomic_write(job_file, job)
    heartbeat.beat("idle")


def main() -> int:
    os.environ["PATH"] = (
        "/opt/homebrew/bin:/usr/local/bin" + os.pathsep + os.environ.get("PATH", "")
    )

    QUEUE_DIR.mkdir(parents=True, exist_ok=True)

    running_pid = another_worker_alive()
    if running_pid:
        print(
            f"Another Video to Text worker is already running (pid {running_pid}). "
            "Stop it first, or just keep using that one.",
            flush=True,
        )
        return 1

    device = "cpu"
    print(f"Video to Text worker started. Queue: {QUEUE_DIR}", flush=True)
    print(f"Device: {device}", flush=True)

    heartbeat = Heartbeat(device)
    heartbeat.beat("idle")
    heartbeat.start()

    requeue_orphans()

    try:
        while True:
            found = False
            for job_file in sorted(QUEUE_DIR.glob("*/job.json")):
                job = load_job(job_file)
                if job and job.get("status") == "queued":
                    found = True
                    print(
                        f"Processing {job.get('id')} with {job.get('model')}",
                        flush=True,
                    )
                    process_job(job_file, heartbeat)
            if not found:
                heartbeat.beat("idle")
                time.sleep(2)
    finally:
        heartbeat.stop()

    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except KeyboardInterrupt:
        sys.exit(0)
