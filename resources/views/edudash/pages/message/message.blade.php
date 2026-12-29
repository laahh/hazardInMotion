@extends('edudash.layouts.app')

@php
    $users ??= [
        ['id' => 1, 'name' => 'Kathryn Murphy', 'image' => asset('edudash-assets/images/chat/11.png'), 'lastMessage' => 'hey! there i\'m...', 'time' => '12:30 PM', 'unreadCount' => 8],
        ['id' => 2, 'name' => 'James Michael', 'image' => asset('edudash-assets/images/chat/3.png'), 'lastMessage' => 'hey! there i\'m...', 'time' => '12:30 PM', 'unreadCount' => 8],
        ['id' => 3, 'name' => 'Russell Lucas', 'image' => asset('edudash-assets/images/chat/4.png'), 'lastMessage' => 'hey! there i\'m...', 'time' => '12:30 PM', 'unreadCount' => 8],
        ['id' => 4, 'name' => 'Caleb Bradley', 'image' => asset('edudash-assets/images/chat/5.png'), 'lastMessage' => 'hey! there i\'m...', 'time' => '12:30 PM', 'unreadCount' => 8],
        ['id' => 5, 'name' => 'Bobby Roy', 'image' => asset('edudash-assets/images/chat/6.png'), 'lastMessage' => 'hey! there i\'m...', 'time' => '12:30 PM', 'unreadCount' => 8],
        ['id' => 6, 'name' => 'Vincent Liam', 'image' => asset('edudash-assets/images/chat/7.png'), 'lastMessage' => 'hey! there i\'m...', 'time' => '12:30 PM', 'unreadCount' => 8],
        ['id' => 7, 'name' => 'Randy Mason', 'image' => asset('edudash-assets/images/chat/8.png'), 'lastMessage' => 'hey! there i\'m...', 'time' => '12:30 PM', 'unreadCount' => 8],
        ['id' => 8, 'name' => 'Albert Wayne', 'image' => asset('edudash-assets/images/chat/9.png'), 'lastMessage' => 'hey! there i\'m...', 'time' => '12:30 PM', 'unreadCount' => 8],
        ['id' => 9, 'name' => 'Elijah Willie', 'image' => asset('edudash-assets/images/chat/10.png'), 'lastMessage' => 'hey! there i\'m...', 'time' => '12:30 PM', 'unreadCount' => 8],
    ];
    $activeUserId ??= 1;
    $activeUser ??= ['id' => 1, 'name' => 'Kathryn Murphy', 'image' => asset('edudash-assets/images/chat/11.png'), 'lastMessage' => 'hey! there i\'m...', 'time' => '12:30 PM', 'unreadCount' => 8];
    $currentMessages ??= [
        [
            'text' => 'It is a long established fact that a reader will be distracted by the readable content of a page when looking at its layout. The point of using Lorem Ipsum is that it has a more-or-less normal distribution of letters.',
            'time' => '6.30 pm',
            'isMyMessage' => false,
        ],
        [
            'text' => 'It is a long established fact that a reader will be distracted by the readable content of a page when looking at its layout. The point of using Lorem Ipsum is that it has a more-or-less normal distribution of letters.',
            'time' => '6.30 pm',
            'isMyMessage' => true,
        ],
        [
            'text' => 'The point of using Lorem Ipsum is that it has a more-or-less normal distribution of letters, as opposed to using \'Content here, content here\', making it look like readable English. Many desktop publishing packages and web page editors now use Lorem Ipsum as their default.Contrary to popular belief, Lorem Ipsum is not simply random text is the model text for your company.',
            'time' => '6.30 pm',
            'isMyMessage' => false,
        ],
    ];
@endphp

@section('content')
    @include('edudash.components.message.breadcrumb')

    <div class="mt-24">
      <div class="chat-wrapper">
        @include('edudash.components.message.chat-sidebar')

        @include('edudash.components.message.chat-area', ['messages' => $currentMessages])
      </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const list = document.querySelector('[data-chat-messages]');
            const header = document.querySelector('[data-chat-header]');
            const form = document.querySelector('[data-chat-form]');
            const users = document.querySelectorAll('[data-chat-user]');
            let activeUser = document.querySelector('[data-chat-user].active');
            const messages = new Map([[activeUser, Array.from(list.children)]]);

            users.forEach((user) => {
                user.addEventListener('click', () => {
                    messages.set(activeUser, Array.from(list.children));
                    activeUser.classList.remove('active');
                    activeUser = user;
                    user.classList.add('active');

                    const unread = user.querySelector('.action span');
                    if (unread) unread.remove();

                    header.querySelector('img').src = user.querySelector('img').src;
                    header.querySelector('h6').textContent = user.querySelector('h6').textContent;
                    list.replaceChildren(...(messages.get(user) || []));
                });
            });

            form.addEventListener('submit', (event) => {
                event.preventDefault();
                const input = form.querySelector('input[type="text"]');
                if (!input.value.trim()) return;

                const message = document.createElement('div');
                message.className = 'chat-single-message right';
                message.innerHTML = '<div class="chat-message-content"><p class="mb-3"></p><p class="chat-time mb-0"><span></span></p></div>';
                message.querySelector('.mb-3').textContent = input.value;
                message.querySelector('span').textContent = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                list.appendChild(message);
                input.value = '';
            });
        })();
    </script>
@endpush
