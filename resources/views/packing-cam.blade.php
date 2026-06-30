<!DOCTYPE html>
<html lang="id">
    <style>
            .camera-fullscreen {
                position: fixed !important;
                inset: 0 !important;
                width: 100vw !important;
                height: 100vh !important;
                z-index: 9999 !important;
                background: black !important;
            }

            .camera-fullscreen video {
                width: 100% !important;
                height: 100% !important;
                object-fit: cover !important;
            }
</style>
<head>
    <meta charset="UTF-8">
    <!-- Tambahkan ini tepat di bawah tag <meta charset="..."> -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta http-equiv="Permissions-Policy" content="camera=*">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Rekam Video Packing</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
</head>

<body class="bg-gray-100 min-h-screen p-4 font-sans">

    <div class="max-w-3xl mx-auto">
        <div class="bg-white rounded-lg shadow-md p-4 mb-4 flex justify-between items-center">
            <div>
                <h1 class="text-xl font-bold text-gray-800">Sistem Packing Video</h1>
                <p class="text-sm text-gray-500">Scan resi untuk mulai/berhenti merekam</p>
            </div>
            <div id="statusBadge" class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm font-semibold flex items-center gap-2">
                <span class="w-1 h-1 rounded-full bg-blue-500 animate-pulse"></span>
                Menunggu Kamera...
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-md p-4 mb-4 relative overflow-hidden">
            <div id="cooldownOverlay" class="absolute inset-0 bg-black/50 z-20 hidden flex items-center justify-center">
                <div class="text-white text-xl font-bold bg-red-600 px-4 py-1 rounded-lg shadow-lg animate-bounce">
                    Jeda 2 Detik...
                </div>
            </div>

            <div id="cameraContainer"
                      class="relative bg-black rounded-lg overflow-hidden w-full h-[70vh] flex items-center justify-center">
                <video id="videoPreview" class="w-full h-full object-cover" autoplay playsinline muted></video>
                <div id="recordingTimer"
                      class="absolute top-4 left-4 z-20 bg-red-600 text-white px-3 py-1 rounded-lg font-mono text-lg hidden">
                      🔴 00:00
                </div>
                <style>
                        #cameraContainer{
                            width:100%;
                            height:calc(100vh - 180px);
                            background:black;
                        }

                        #videoPreview{
                            width:100%;
                            height:100%;
                            object-fit:cover;
                        }
                        </style>                   
                    <button
                        id="fullscreenBtn"
                        onclick="toggleFullscreen()"
                        class="absolute bottom-4 right-4 z-20 bg-blue-600 text-white px-3 py-2 rounded-lg">
                        ⛶ Fullscreen
                    </button>
                <div class="absolute inset-0 z-10 border-[3px] border-dashed border-white/50 m-8 rounded-xl pointer-events-none flex items-center justify-center">
                    <div id="scanTarget" class="w-full h-full border-2 border-red-500/0 transition-colors duration-300"></div>
                </div>
            </div>

            <div class="mt-4 flex flex-col sm:flex-row gap-3 justify-between items-center">
                <select id="cameraSelect" class="block w-full sm:w-auto p-2 border border-gray-300 rounded-md text-sm focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Memuat kamera...</option>
                </select>
                <div class="text-sm font-mono bg-gray-100 px-3 py-2 rounded border border-gray-200 w-full sm:w-auto text-center">
                    No. Resi Aktif: <span id="activeBarcodeTxt" class="font-bold text-blue-600">Belum ada</span>
                </div>
            </div>
        </div>

        <canvas id="hiddenCanvas" class="hidden"></canvas>

        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-200 bg-gray-50 flex justify-between items-center">
                <h3 class="font-semibold text-gray-800">Riwayat Sesi Ini</h3>
                <div class="w-full sm:w-64">
                    <input type="text" id="searchInput" onkeyup="filterTable()" placeholder="🔍 Cari No. Resi..." 
                    class="w-full px-3 py-1.5 border border-gray-300 rounded-md text-sm focus:ring-2 focus:ring-blue-500 outline-none transition-shadow">
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left text-gray-500">
                    <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                        <tr>
                            <th class="px-4 py-3">Tanggal / Waktu</th>
                            <th class="px-4 py-3">No. Resi</th>
                            <th class="px-4 py-3">Video</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody id="historyTableBody">
                        <tr id="emptyRow">
                            <td colspan="4" class="px-4 py-8 text-center text-gray-400">Belum ada data rekaman.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Video Player -->
    <div id="videoModal" class="fixed inset-0 bg-black/80 z-50 hidden flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white rounded-lg shadow-2xl max-w-2xl w-full overflow-hidden">
            <div class="p-3 border-b flex justify-between items-center bg-gray-50">
                <h3 class="font-bold text-gray-800">Putar Ulang Video</h3>
                <button onclick="closeVideoModal()" class="text-red-500 hover:text-red-700 font-bold text-2xl leading-none">&times;</button>
            </div>
            <div class="bg-black aspect-video flex items-center justify-center w-full">
                <video id="modalVideoPlayer" controls class="w-full h-full" playsinline></video>
            </div>
        </div>
    </div>

    <script>
        const videoElement = document.getElementById('videoPreview');
        const canvasElement = document.getElementById('hiddenCanvas');
        const canvasCtx = canvasElement.getContext('2d', { willReadFrequently: true });
        const cameraSelect = document.getElementById('cameraSelect');
        const statusBadge = document.getElementById('statusBadge');
        const activeBarcodeTxt = document.getElementById('activeBarcodeTxt');
        const cooldownOverlay = document.getElementById('cooldownOverlay');
        const historyTableBody = document.getElementById('historyTableBody');
        const emptyRow = document.getElementById('emptyRow');

        let mediaRecorder;
        let recordedChunks = [];
        let recordingStartTime = null;
        let timerInterval = null;
        let isRecording = false;
        let currentBarcode = null;
        let lastScanTime = 0;
        const COOLDOWN_MS = 1000; 
        
        
        function speak(text) {
            const msg = new SpeechSynthesisUtterance(text);
            msg.lang = 'id-ID';
            window.speechSynthesis.speak(msg);

        }

        function startTimer() {
            const timerEl = document.getElementById('recordingTimer');

            recordingStartTime = Date.now();
            timerEl.classList.remove('hidden');

            timerInterval = setInterval(() => {
                const elapsed = Math.floor(
                    (Date.now() - recordingStartTime) / 1000
                );

                const minutes = String(
                    Math.floor(elapsed / 60)
                ).padStart(2, '0');

                const seconds = String(
                    elapsed % 60
                ).padStart(2, '0');

                timerEl.innerHTML =
                    `🔴 ${minutes}:${seconds}`;
            }, 1000);
            }

        function stopTimer() {
            clearInterval(timerInterval);

            const timerEl =
                document.getElementById('recordingTimer');

            timerEl.classList.add('hidden');
            timerEl.innerHTML = '🔴 00:00';
            }
        

        async function setupCamera() {
            try {
                const devices = await navigator.mediaDevices.enumerateDevices();
                const videoDevices = devices.filter(device => device.kind === 'videoinput');
                cameraSelect.innerHTML = '';
                videoDevices.forEach(device => {
                    const option = document.createElement('option');
                    option.value = device.deviceId;
                    option.text = device.label || `Kamera ${cameraSelect.length + 1}`;
                    cameraSelect.appendChild(option);
                });
                if (videoDevices.length > 0) startStream(videoDevices[0].deviceId);
            } catch (error) {
                alert("Gagal mengakses kamera.");
            }
        }

        async function startStream(deviceId) {
            if (videoElement.srcObject) videoElement.srcObject.getTracks().forEach(track => track.stop());
            const stream = await navigator.mediaDevices.getUserMedia({ video: { deviceId: deviceId ? { exact: deviceId } : undefined, facingMode: 'environment' } });
            videoElement.srcObject = stream;
            updateStatus("Menunggu Scan Resi", "bg-green-100 text-green-800", "bg-green-500");
            videoElement.addEventListener('loadeddata', scanLoop);
        }

        function scanLoop() {
            if (videoElement.readyState === videoElement.HAVE_ENOUGH_DATA) {
                canvasElement.width = videoElement.videoWidth;
                canvasElement.height = videoElement.videoHeight;
                canvasCtx.drawImage(videoElement, 0, 0, canvasElement.width, canvasElement.height);
                const imageData = canvasCtx.getImageData(0, 0, canvasElement.width, canvasElement.height);
                const code = jsQR(imageData.data, imageData.width, imageData.height);
                if (code) handleBarcode(code.data);
            }
            requestAnimationFrame(scanLoop);
        }

        function handleBarcode(scannedData) {
            const now = Date.now();
            if (now - lastScanTime < COOLDOWN_MS) return;
            lastScanTime = now;
            showCooldownUI();

            if (!isRecording) {
                speak("Kamera dimulai");
                startRecording(scannedData);
            } else if (scannedData === currentBarcode) {
                speak("Proses packing berakhir");
                stopRecording();
            }
        }

        function startRecording(barcode) {
            currentBarcode = barcode;
            isRecording = true;
            activeBarcodeTxt.textContent = barcode;
            recordedChunks = [];
            mediaRecorder = new MediaRecorder(videoElement.srcObject);
            mediaRecorder.ondataavailable = (e) => { if (e.data.size > 0) recordedChunks.push(e.data); };
            
            // Kita pass currentBarcode saat mediaRecorder berhenti agar datanya tidak hilang
            mediaRecorder.onstop = () => processVideoData(currentBarcode);
            
            mediaRecorder.start();

                startTimer();

                updateStatus( "🔴 Sedang Merekam...","bg-red-100 text-red-800","bg-red-500");  
        }

        function stopRecording() {
            mediaRecorder.stop();
            stopTimer();
            isRecording = false;
            activeBarcodeTxt.textContent = "Belum ada";
            // PENTING: Jangan set currentBarcode = null di sini! 
            // Kita reset nilainya setelah video selesai diproses di fungsi processVideoData.
            updateStatus("Menunggu Scan Resi", "bg-green-100 text-green-800", "bg-green-500");
        }

        
    async function processVideoData(barcodeId) {
                // 1. Ambil data dari blob
                const blob = new Blob(recordedChunks, { type: 'video/webm' });

                // 2. Siapkan FormData untuk dikirim ke Laravel
                const formData = new FormData();
                formData.append('barcode_id', barcodeId);
                formData.append('video', blob, 'video_' + barcodeId + '.webm');

                // 3. Tampilkan pesan status "Sedang Menyimpan..."
                updateStatus("⏳ Menyimpan ke server...", "bg-yellow-100 text-yellow-800", "bg-yellow-500");

                try {
        // 4. Kirim ke server menggunakan fetch
        const response = await fetch('/upload-video', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            },
            body: formData
        });

    async function loadHistoryFromDB() {
            try {
                const res = await fetch('/packing-history');
                const data = await res.json();

                console.log("DATA DB:", data);

                if (emptyRow) emptyRow.style.display = 'none';

                data.forEach(item => {
                    addHistoryRow(
                        item.barcode_id,
                        `/storage/${item.video_path}`,
                        true,
                        item.created_at
                    );
                });

            } catch (error) {
        console.error("Gagal load history:", error);
    }
}

        const result = await response.json();

        if (response.ok) {
            // 5. Jika sukses, update UI riwayat
            addHistoryRow(barcodeId,result.video_url,true);
            updateStatus("Menunggu Scan Resi", "bg-green-100 text-green-800", "bg-green-500");
        } else {
            throw new Error(result.message || 'Gagal menyimpan');
        }
    } catch (error) {
        console.error('Upload Error:', error);
        addHistoryRow(barcodeId, 'Gagal', false);
        updateStatus("Gagal Menyimpan", "bg-red-100 text-red-800", "bg-red-500");
    }

    currentBarcode = null;
}

function addHistoryRow(barcodeId, videoUrl, isSuccess, createdAt = null) {

    if (emptyRow) emptyRow.style.display = 'none';

    const now = createdAt
        ? new Date(createdAt).toLocaleString('id-ID')
        : new Date().toLocaleString('id-ID');

    const tr = document.createElement('tr');

    tr.innerHTML = `
        <td class="px-4 py-3">${now}</td>
        <td class="px-4 py-3 font-bold text-blue-600">${barcodeId}</td>
        <td class="px-4 py-3">
            ${isSuccess ? `
                <button onclick="openVideoModal('${videoUrl}')"
                    class="text-xs bg-blue-500 text-white px-3 py-1.5 rounded">
                    ▶ Putar Ulang
                </button>
            ` : 'Gagal'}
        </td>
        <td class="px-4 py-3 ${isSuccess ? 'text-green-600' : 'text-red-600'} font-medium">
            ${isSuccess ? '✓ Tersimpan' : '✗ Gagal'}
        </td>
    `;

    historyTableBody.appendChild(tr);


}

        // Fungsi untuk membuka Modal Video
        function openVideoModal(videoUrl) {
            const modal = document.getElementById('videoModal');
            const player = document.getElementById('modalVideoPlayer');
            player.src = videoUrl;
            modal.classList.remove('hidden');
            player.play(); // Putar otomatis saat dibuka
        }

        // Fungsi untuk menutup Modal Video
        function closeVideoModal() {
            const modal = document.getElementById('videoModal');
            const player = document.getElementById('modalVideoPlayer');
            player.pause(); // Hentikan video
            player.src = ''; // Kosongkan source
            modal.classList.add('hidden');
        }

        function updateStatus(text, bgClass, dotClass) {
            statusBadge.className = `${bgClass} px-3 py-1 rounded-full text-sm font-semibold flex items-center gap-2`;
            statusBadge.innerHTML = `<span class="w-2 h-2 rounded-full ${dotClass}"></span>${text}`;
        }

        function showCooldownUI() {
            cooldownOverlay.classList.remove('hidden');
            setTimeout(() => cooldownOverlay.classList.add('hidden'), COOLDOWN_MS);
        }

        function filterTable() {

    const keyword = document
        .getElementById('searchInput')
        .value
        .trim()
        .toLowerCase();

    document
        .querySelectorAll('#historyTableBody tr')
        .forEach(row => {

            if (row.id === 'emptyRow') return;

            const barcode = row.children[1]
                ?.textContent
                ?.toLowerCase() || '';

            row.style.display =
                barcode.includes(keyword)
                ? ''
                : 'none';
                
        });
}
async function toggleFullscreen() {

    if (!document.fullscreenElement) {

        const videoContainer =
            document.getElementById('cameraContainer');

        try {

            if (videoContainer.requestFullscreen) {
                await videoContainer.requestFullscreen();
            } else if (videoContainer.webkitRequestFullscreen) {
                await videoContainer.webkitRequestFullscreen();
            }

            document.getElementById('fullscreenBtn').innerHTML =
                '✕ Keluar Fullscreen';

        } catch (err) {
            console.error(err);
        }

    } else {

        await document.exitFullscreen();

        document.getElementById('fullscreenBtn').innerHTML =
            '⛶ Fullscreen';
    }
}
        window.addEventListener('load', async () => {
            await setupCamera();
            await loadHistoryFromDB(); // <- sekarang sudah ADA
});
    </script>
</body>
</html>