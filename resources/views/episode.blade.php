@extends('layouts.app')

@section('title', $anime->anime_name . ' - ' . $episode->episode_name)

@section('content')
    <div class="mb-3">
        <a href="{{ route('anime.show', $anime->anime_id) }}" class="back-link">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 15l-5-5m0 0l5-5m-5 5h18"/></svg>
            العودة إلى صفحة الأنمي
        </a>
    </div>

    <h1 class="text-lg md:text-xl font-bold font-display text-text mb-4">
        {{ $anime->anime_name }} <span class="text-muted font-normal">| {{ $episode->episode_name }}</span>
    </h1>

    <div class="relative w-full aspect-video bg-deep rounded-xl overflow-hidden border border-border mb-5">
        <div id="player-status" class="absolute inset-0 flex flex-col items-center justify-center bg-deep/95 z-10 hidden">
            <svg class="animate-spin h-7 w-7 text-accent mb-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/>
            </svg>
            <span id="status-text" class="text-xs text-muted">جاري فك تشفير خادم CDN...</span>
        </div>
        <video id="main-player" controls class="w-full h-full object-contain hidden">
            <source id="player-source" src="" type="video/mp4">
        </video>
        <iframe id="embed-frame" class="w-full h-full border-0 hidden" allowfullscreen></iframe>
        <div id="player-placeholder" class="absolute inset-0 flex flex-col items-center justify-center text-center p-6 bg-surface">
            <div class="w-12 h-12 rounded-full bg-elevated flex items-center justify-center mb-3">
                <svg class="w-5 h-5 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-base font-bold text-text mb-1">اختر خادم المشاهدة</h3>
            <p class="text-xs text-dim">اختر أحد الخوادم المتوفرة بالأسفل لبدء التشغيل.</p>
        </div>
    </div>

    <div class="mb-8">
        <h3 class="text-xs font-bold text-muted uppercase tracking-wide mb-3">خوادم التشغيل المتاحة</h3>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            @foreach($streams as $index => $stream)
                @php $isCdn = ($stream->server_name === 'cdn'); @endphp
                <button onclick="playStream('{{ $stream->server_name }}', '{{ $stream->url }}', this)"
                        class="card-base p-3 text-center group hover:border-border-hover cursor-pointer">
                    <span class="text-xs text-dim uppercase font-semibold">{{ $stream->server_name }}</span>
                    <span class="text-xs text-muted mt-1 block">{{ $isCdn ? 'سيرفر CDN رئيسي' : 'سيرفر خارجي #' . ($index + 1) }}</span>
                </button>
            @endforeach
        </div>
    </div>

    <div id="quality-selector" class="mb-8 hidden card-base p-4">
        <h4 class="text-xs font-bold text-muted mb-3">الجودة المتاحة للـ CDN</h4>
        <div class="flex gap-2 flex-wrap" id="quality-buttons-container"></div>
    </div>
@endsection

@section('scripts')
<script>
    const p=document.getElementById('main-player'),s=document.getElementById('player-source'),ef=document.getElementById('embed-frame'),ph=document.getElementById('player-placeholder'),st=document.getElementById('player-status'),stx=document.getElementById('status-text'),qs=document.getElementById('quality-selector'),qc=document.getElementById('quality-buttons-container');
    function playStream(n,u,b){
        p.classList.add('hidden');ef.classList.add('hidden');ph.classList.add('hidden');st.classList.add('hidden');qs.classList.add('hidden');p.pause();
        if(n==='cdn'){
            st.classList.remove('hidden');stx.innerText='جاري فك تشفير خادم CDN...';
            fetch('/api/resolve-stream?url='+encodeURIComponent(u)).then(r=>r.json()).then(d=>{
                st.classList.add('hidden');if(d.error){alert('خطأ: '+d.error);return}
                qc.innerHTML='';Object.keys(d).forEach(q=>{
                    let lb='جودة منخفضة';if(q.includes('s.mp4'))lb='جودة متوسطة';if(q.includes('h.mp4'))lb='جودة عالية';if(q.includes('hh.mp4'))lb='جودة فائقة';
                    const b=document.createElement('button');b.className='btn-ghost cursor-pointer';b.innerText=lb;
                    b.onclick=()=>{s.src=d[q];p.load();p.classList.remove('hidden');p.play()};qc.appendChild(b)
                });qs.classList.remove('hidden');const fk=Object.keys(d)[0];if(fk){s.src=d[fk];p.load();p.classList.remove('hidden');p.play()}
            }).catch(e=>{st.classList.add('hidden');alert('خطأ: '+e)})
        }else{ef.src=u;ef.classList.remove('hidden')}
    }
</script>
@endsection
