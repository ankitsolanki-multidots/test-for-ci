(function () {
	const root = document.querySelector(".vtt-app");
	if (!root || typeof vttApp === "undefined") {
		return;
	}

	const form = root.querySelector('[data-role="form"]');
	const fileInput = root.querySelector('[data-role="file"]');
	const drop = root.querySelector('[data-role="drop"]');
	const filename = root.querySelector('[data-role="filename"]');
	const submit = root.querySelector('[data-role="submit"]');
	const progress = root.querySelector('[data-role="progress"]');
	const bar = root.querySelector('[data-role="bar"]');
	const statusText = root.querySelector('[data-role="status-text"]');
	const result = root.querySelector('[data-role="result"]');
	const textEl = root.querySelector('[data-role="text"]');
	const segmentsEl = root.querySelector('[data-role="segments"]');
	const copyBtn = root.querySelector('[data-role="copy"]');
	const downloadBtn = root.querySelector('[data-role="download"]');
	const workerEl = root.querySelector('[data-role="worker"]');

	let pollTimer = null;
	let lastText = "";
	let lastName = "transcript";

	function setWorker(on, message) {
		workerEl.classList.toggle("is-on", on);
		workerEl.classList.toggle("is-off", !on);
		if (message) {
			workerEl.textContent = message;
		}
	}

	function setProgress(percent) {
		const track = progress.querySelector(".vtt-bar");
		if (typeof percent === "number" && percent > 0) {
			track.classList.add("is-tracked");
			bar.style.width = Math.min(100, percent) + "%";
		} else {
			track.classList.remove("is-tracked");
			bar.style.width = "";
		}
	}

	function formatTime(seconds) {
		const s = Math.max(0, Math.floor(seconds || 0));
		const m = Math.floor(s / 60);
		const r = s % 60;
		return String(m).padStart(2, "0") + ":" + String(r).padStart(2, "0");
	}

	function renderJob(job) {
		lastText = job.text || "";
		lastName = (job.original_name || "transcript").replace(/\.[^.]+$/, "");
		textEl.textContent = lastText;
		segmentsEl.innerHTML = "";
		(job.segments || []).forEach(function (seg) {
			const li = document.createElement("li");
			const time = document.createElement("time");
			time.textContent = formatTime(seg.start) + "–" + formatTime(seg.end);
			const p = document.createElement("span");
			p.textContent = seg.text || "";
			li.appendChild(time);
			li.appendChild(p);
			segmentsEl.appendChild(li);
		});
	}

	async function poll(jobId) {
		const url = vttApp.ajaxUrl + "?action=vtt_status&nonce=" + encodeURIComponent(vttApp.nonce) + "&job_id=" + encodeURIComponent(jobId);
		const res = await fetch(url, { credentials: "same-origin" });
		const json = await res.json();
		if (!json.success) {
			throw new Error(json.data && json.data.message ? json.data.message : vttApp.i18n.error);
		}
		const job = json.data.job;
		const worker = json.data.worker;
		setWorker(!!worker.running, worker.message);
		statusText.textContent = job.message || vttApp.i18n.processing;
		setProgress(job.progress);

		if (job.status === "done") {
			setProgress(100);
			progress.querySelector(".vtt-bar").classList.add("is-done");
			statusText.textContent = vttApp.i18n.done;
			result.hidden = false;
			renderJob(job);
			submit.disabled = false;
			return true;
		}

		if (job.status === "error") {
			statusText.textContent = job.error || vttApp.i18n.error;
			submit.disabled = false;
			return true;
		}

		if (!worker.running) {
			statusText.textContent = vttApp.i18n.workerOff;
		}

		return false;
	}

	fileInput.addEventListener("change", function () {
		if (fileInput.files[0]) {
			filename.textContent = fileInput.files[0].name;
		}
	});

	["dragenter", "dragover"].forEach(function (evt) {
		drop.addEventListener(evt, function (e) {
			e.preventDefault();
			drop.classList.add("is-drag");
		});
	});
	["dragleave", "drop"].forEach(function (evt) {
		drop.addEventListener(evt, function (e) {
			e.preventDefault();
			drop.classList.remove("is-drag");
		});
	});
	drop.addEventListener("drop", function (e) {
		const files = e.dataTransfer.files;
		if (files && files[0]) {
			fileInput.files = files;
			filename.textContent = files[0].name;
		}
	});

	form.addEventListener("submit", async function (e) {
		e.preventDefault();
		if (!fileInput.files[0]) {
			return;
		}

		submit.disabled = true;
		result.hidden = true;
		progress.hidden = false;
		progress.querySelector(".vtt-bar").classList.remove("is-done");
		setProgress(0);
		statusText.textContent = vttApp.i18n.uploading;

		const data = new FormData();
		data.append("action", "vtt_upload");
		data.append("nonce", vttApp.nonce);
		data.append("video", fileInput.files[0]);
		data.append("model", root.querySelector('[data-role="model"]').value);
		data.append("language", root.querySelector('[data-role="language"]').value);

		try {
			const res = await fetch(vttApp.ajaxUrl, {
				method: "POST",
				body: data,
				credentials: "same-origin",
			});
			const json = await res.json();
			if (!json.success) {
				throw new Error(json.data && json.data.message ? json.data.message : vttApp.i18n.error);
			}

			setWorker(!!json.data.worker.running, json.data.worker.message);
			statusText.textContent = json.data.job.message || vttApp.i18n.queued;

			const jobId = json.data.job.id;
			if (pollTimer) {
				clearInterval(pollTimer);
			}
			const tick = async function () {
				try {
					const done = await poll(jobId);
					if (done) {
						clearInterval(pollTimer);
					}
				} catch (err) {
					clearInterval(pollTimer);
					statusText.textContent = err.message;
					submit.disabled = false;
				}
			};
			await tick();
			pollTimer = setInterval(tick, 2500);
		} catch (err) {
			statusText.textContent = err.message;
			submit.disabled = false;
		}
	});

	copyBtn.addEventListener("click", async function () {
		try {
			await navigator.clipboard.writeText(lastText);
			copyBtn.textContent = vttApp.i18n.copied;
			setTimeout(function () {
				copyBtn.textContent = vttApp.i18n.copy;
			}, 1500);
		} catch (err) {
			copyBtn.textContent = vttApp.i18n.error;
		}
	});

	downloadBtn.addEventListener("click", function () {
		const blob = new Blob([lastText], { type: "text/plain;charset=utf-8" });
		const a = document.createElement("a");
		a.href = URL.createObjectURL(blob);
		a.download = lastName + ".txt";
		a.click();
		URL.revokeObjectURL(a.href);
	});

	fetch(vttApp.ajaxUrl + "?action=vtt_worker&nonce=" + encodeURIComponent(vttApp.nonce), { credentials: "same-origin" })
		.then(function (res) { return res.json(); })
		.then(function (json) {
			if (json.success) {
				setWorker(!!json.data.running, json.data.message);
			}
		})
		.catch(function () {});
})();
