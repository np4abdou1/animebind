@extends('layouts.app')

@section('title', $anime->anime_name . ' - ' . $episode->episode_name)

@section('content')
    <div class="mb-4">
        <a href="{{ route('anime.show', $anime->anime_id) }}" class="text-xs text-gray-500 hover:text-white transition">
            &larr; العودة إلى صفحة الأنمي
        </a>
    </div>

    <h1 class="text-2xl font-bold text-white mb-6">
        {{ $anime->anime_name }} <span class="text-gray-500">| {{ $episode->episode_name }}</span>
    </h1>

    <!-- Player Screen Container -->
    <div class="relative w-full aspect-video bg-black rounded-lg overflow-hidden border border-[#222] mb-6">
        <!-- Loader Status -->
        <div id="player-status" class="absolute inset-0 flex flex-col items-center justify-center bg-[#0d0d0d] z-10 hidden">
            <svg class="animate-spin h-8 w-8 text-white mb-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span id="status-text" class="text-xs text-gray-400">يرجى الانتظار، جاري فك تشفير خادم CDN...</span>
        </div>

        <!-- Video Player Element -->
        <video id="main-player" controls class="w-full h-full object-contain hidden">
            <source id="player-source" src="" type="video/mp4">
            متصفحك لا يدعم تشغيل الفيديو.
        </video>

        <!-- Placeholder/Embed Iframe Frame -->
        <iframe id="embed-frame" class="w-full h-full border-0 hidden" allowfullscreen></iframe>

        <!-- Initial Placeholder Message -->
        <div id="player-placeholder" class="absolute inset-0 flex flex-col items-center justify-center text-center p-6 bg-[#111]">
            <span class="text-4xl mb-3">🎬</span>
            <h3 class="text-lg font-bold text-white mb-2">اختر خادم المشاهدة</h3>
            <p class="text-xs text-gray-500">يرجى النقر على أحد الخوادم المتوفرة بالأسفل لبدء تشغيل الحلقة.</p>
        </div>
    </div>

    <!-- Servers List / Selection -->
    <div class="mb-10">
        <h3 class="text-sm font-bold text-gray-400 mb-4">خوادم التشغيل المتاحة:</h3>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            @foreach($streams as $index => $stream)
                @php
                    $isCdn = ($stream->server_name === 'cdn');
                @endphp
                <button onclick="playStream('{{ $stream->server_name }}', '{{ $stream->url }}', this)" 
                        class="bg-[#121212] border border-[#222] hover:border-gray-400 text-white p-3 rounded text-sm text-center font-semibold transition group flex flex-col items-center justify-center">
                    <span class="text-xs text-gray-500 uppercase">{{ $stream->server_name }}</span>
                    <span class="text-xs text-gray-300 mt-1">
                        {{ $isCdn ? 'سيرفر CDN رئيسي' : 'سيرفر خارجي #' . ($index + 1) }}
                    </span>
                </button>
            @endforeach
        </div>
    </div>

    <!-- Quality Selector Row (Only for CDN server) -->
    <div id="quality-selector" class="mb-10 hidden bg-[#141414] p-4 rounded-lg border border-[#222]">
        <h4 class="text-xs font-bold text-gray-400 mb-3">الجودة المتاحة للـ CDN:</h4>
        <div class="flex gap-3" id="quality-buttons-container">
            <!-- Dynamic Buttons will be injected here -->
        </div>
    </div>
@endsection

@section('scripts')
<script>
    const player = document.getElementById('main-player');
    const source = document.getElementById('player-source');
    const embedFrame = document.getElementById('embed-frame');
    const placeholder = document.getElementById('player-placeholder');
    const statusDiv = document.getElementById('player-status');
    const statusText = document.getElementById('status-text');
    const qualitySelector = document.getElementById('quality-selector');
    const qualityContainer = document.getElementById('quality-buttons-container');

    function playStream(serverName, url, btn) {
        // Reset view states
        player.classList.add('hidden');
        embedFrame.classList.add('hidden');
        placeholder.classList.add('hidden');
        statusDiv.classList.add('hidden');
        qualitySelector.classList.add('hidden');
        player.pause();

        if (serverName === 'cdn') {
            // CDN flows
            statusDiv.classList.remove('hidden');
            statusText.innerText = "جاري فك تشفير خادم CDN رئيسي...";

            // Make call to backend decryptor
            fetch(`/api/resolve-stream?url=${encodeURIComponent(url)}`)
                .then(response => response.json())
                .then(data => {
                    statusDiv.classList.add('hidden');
                    if (data.error) {
                        alert("حدث خطأ في فك تشفير السيرفر: " + data.error);
                        return;
                    }
                    
                    // Render Quality selector buttons
                    qualityContainer.innerHTML = '';
                    Object.keys(data).forEach(quality => {
                        const directUrl = data[quality];
                        const qBtn = document.createElement('button');
                        qBtn.className = "bg-[#222] hover:bg-white hover:text-black text-white px-4 py-2 rounded text-xs font-bold transition";
                        // Mapping names dynamically
                        let label = "جودة منخفضة";
                        if (quality.includes('s.mp4')) label = "جودة متوسطة";
                        if (quality.includes('h.mp4')) label = "جودة عالية";
                        if (quality.includes('hh.mp4')) label = "جودة فائقة";
                        
                        qBtn.innerText = label;
                        qBtn.onclick = () => {
                            // Inject stream URL directly into the player
                            source.src = directUrl;
                            player.load();
                            player.classList.remove('hidden');
                            player.play();
                        };
                        qualityContainer.appendChild(qBtn);
                    });
                    
                    qualitySelector.classList.remove('hidden');
                    
                    // Autoplay the first quality link
                    const firstQualityKey = Object.keys(data)[0];
                    if (firstQualityKey) {
                        source.src = data[firstQualityKey];
                        player.load();
                        player.classList.remove('hidden');
                        player.play();
                    }
                })
                .catch(err => {
                    statusDiv.classList.add('hidden');
                    alert("خطأ في الاتصال بالسيرفر المحلل: " + err);
                });

        } else {
            // Standard External Embed Server flows
            embedFrame.src = url;
            embedFrame.classList.remove('hidden');
        }
    }
</script>
@endsection
