@extends('admin.layout.app')

@section('content')
<div class="max-w-5xl mx-auto flex flex-col h-[85vh] bg-white rounded-2xl shadow-2xl border border-gray-100 overflow-hidden font-sans">
    
    <div class="px-6 py-4 bg-white/90 backdrop-blur-xl border-b border-gray-100 flex items-center justify-between shadow-sm z-10">
        @php
            $displayName = $user->username ?? $user->nama_pelanggan ?? $user->nama ?? $user->email ?? ('Pelanggan #' . ($user->pelanggan_id ?? $user->sender_id ?? '')); 
            $initial = strtoupper(substr($displayName, 0, 1));
        @endphp
        <div class="flex items-center">
            <div class="relative">
                <div class="w-11 h-11 bg-gradient-to-br from-red-600 to-red-800 rounded-full flex items-center justify-center text-white font-extrabold mr-4 shadow-md border-2 border-white ring-2 ring-red-100">
                    {{ $initial }}
                </div>
                <span class="absolute bottom-0 right-3.5 w-3.5 h-3.5 bg-green-500 border-2 border-white rounded-full"></span>
            </div>
            <div>
                <h2 class="font-extrabold text-gray-800 leading-tight text-lg">
                    {{ $displayName }}
                </h2>
                <p class="text-xs text-green-600 font-semibold flex items-center mt-0.5 tracking-wide">
                    Online
                </p>
            </div>
        </div>
        <a href="{{ route('admin.chat.index') }}" class="w-10 h-10 flex items-center justify-center rounded-full bg-gray-50 text-gray-400 hover:text-gray-700 hover:bg-gray-200 transition-colors">
            <i class="fa-solid fa-times text-lg"></i>
        </a>
    </div>

    <!-- Dotted background pattern -->
    <div id="chatBox" class="flex-1 overflow-y-auto p-6 space-y-4 shadow-inner" style="background-color: #f8fafc; background-image: radial-gradient(#e2e8f0 1px, transparent 1px); background-size: 20px 20px;">
        <div class="flex justify-center mb-6">
            <span class="bg-white/80 backdrop-blur shadow-sm px-4 py-1.5 rounded-full text-xs font-semibold text-gray-400">
                Awal dari percakapan
            </span>
        </div>
        
        @foreach ($messages as $msg)
            @if($msg->sender_type == 'admin')
                <div class="flex justify-end group">
                    <div class="max-w-[70%] bg-gradient-to-br from-red-600 to-red-700 text-white px-5 py-3.5 rounded-2xl rounded-tr-sm shadow-md transition-all hover:-translate-y-0.5">
                        <p class="text-[14px] leading-relaxed">{{ $msg->message }}</p>
                        <div class="text-[10px] text-red-200 mt-2.5 text-right font-medium flex justify-end items-center opacity-80 group-hover:opacity-100 transition-opacity">
                            {{ $msg->created_at->format('H:i') }} <i class="fa-solid fa-check-double ml-1.5 text-white"></i>
                        </div>
                    </div>
                </div>
            @else
                <div class="flex justify-start group">
                    <div class="max-w-[70%] bg-white text-gray-800 px-5 py-3.5 rounded-2xl rounded-tl-sm shadow-md border border-gray-100 transition-all hover:-translate-y-0.5">
                        <p class="text-[14px] leading-relaxed">{{ $msg->message }}</p>
                        <div class="text-[10px] text-gray-400 mt-2.5 font-medium flex items-center opacity-80 group-hover:opacity-100 transition-opacity">
                            {{ $msg->created_at->format('H:i') }}
                        </div>
                    </div>
                </div>
            @endif
        @endforeach
    </div>

    <div class="p-5 bg-white border-t border-gray-100 shadow-[0_-4px_10px_rgba(0,0,0,0.02)] z-10">
        <div class="flex items-center bg-gray-50 border border-gray-200 rounded-full pl-5 pr-2 py-2 focus-within:ring-2 focus-within:ring-red-100 focus-within:border-red-400 focus-within:bg-white transition-all shadow-inner">
            <input type="text" id="messageInput"
                class="flex-1 bg-transparent border-none focus:ring-0 text-sm py-2 px-2 text-gray-700 placeholder-gray-400"
                placeholder="Ketik balasan Anda..."
                autocomplete="off">
            
            <button id="sendBtn" class="ml-2 w-10 h-10 bg-gradient-to-br from-red-600 to-red-700 hover:from-red-700 hover:to-red-800 text-white rounded-full flex items-center justify-center transition-all shadow-md active:scale-95 group">
                <i class="fa-solid fa-paper-plane text-sm group-hover:translate-x-0.5 group-hover:-translate-y-0.5 transition-transform"></i>
            </button>
        </div>
    </div>
</div>

<script>
    const chatBox = document.getElementById('chatBox');
    const sendBtn = document.getElementById('sendBtn');
    const input = document.getElementById('messageInput');

    function scrollBottom() {
        chatBox.scrollTop = chatBox.scrollHeight;
    }
    
    scrollBottom();

    function sendMessage() {
        let message = input.value.trim();
        if (!message) return;

        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        let formData = new FormData();
        formData.append("message", message);
        formData.append("pelanggan_id", "{{ $user->pelanggan_id }}");

        fetch("{{ route('admin.chat.send') }}", {
            method: "POST",
            headers: {
                "X-CSRF-TOKEN": token,
                "Accept": "application/json"
            },
            body: formData
        })
        .then(async res => {
            if (res.status === 419) {
                alert("Sesi telah berakhir, silakan refresh halaman.");
                location.reload();
            }
            return res.json();
        })
        .then(data => {
            input.value = "";
            loadMessages(); 
        })
        .catch(err => console.error("Error:", err));
    }

    sendBtn.addEventListener('click', sendMessage);

    input.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            sendMessage();
        }
    });

    function loadMessages() {
        fetch("{{ route('admin.chat.fetch', $user->pelanggan_id) }}")
            .then(res => res.json())
            .then(data => {
                let html = `
                <div class="flex justify-center mb-6">
                    <span class="bg-white/80 backdrop-blur shadow-sm px-4 py-1.5 rounded-full text-xs font-semibold text-gray-400">
                        Awal dari percakapan
                    </span>
                </div>`;
                data.forEach(msg => {
                    const time = new Date(msg.created_at).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});
                    
                    if (msg.sender_type === "admin") {
                        html += `
                            <div class="flex justify-end group">
                                <div class="max-w-[70%] bg-gradient-to-br from-red-600 to-red-700 text-white px-5 py-3.5 rounded-2xl rounded-tr-sm shadow-md transition-all hover:-translate-y-0.5">
                                    <p class="text-[14px] leading-relaxed">${msg.message}</p>
                                    <div class="text-[10px] text-red-200 mt-2.5 text-right font-medium flex justify-end items-center opacity-80 group-hover:opacity-100 transition-opacity">
                                        ${time} <i class="fa-solid fa-check-double ml-1.5 text-white"></i>
                                    </div>
                                </div>
                            </div>`;
                    } else {
                        html += `
                            <div class="flex justify-start group">
                                <div class="max-w-[70%] bg-white text-gray-800 px-5 py-3.5 rounded-2xl rounded-tl-sm shadow-md border border-gray-100 transition-all hover:-translate-y-0.5">
                                    <p class="text-[14px] leading-relaxed">${msg.message}</p>
                                    <div class="text-[10px] text-gray-400 mt-2.5 font-medium flex items-center opacity-80 group-hover:opacity-100 transition-opacity">
                                        ${time}
                                    </div>
                                </div>
                            </div>`;
                    }
                });
                
                const isAtBottom = chatBox.scrollHeight - chatBox.clientHeight <= chatBox.scrollTop + 100;
                chatBox.innerHTML = html;

                if (isAtBottom) {
                    scrollBottom();
                }
            });
    }

    setInterval(loadMessages, 1000);
</script>
@endsection