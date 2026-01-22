/**
 * This script waits for the DOM to be fully loaded before running any code.
 * It modularizes the initialization of different features for better organization.
 */
document.addEventListener('DOMContentLoaded', () => {
    initializeMobileMenu();
    initializeChatbot();
    initializeLiveSearch();
    initializeProfileDropdowns();
});

/**
 * Initializes the mobile navigation menu (hamburger icon).
 */
function initializeMobileMenu() {
    const mobileMenuIcon = document.querySelector('.mobile-menu-icon');
    const navMenu = document.querySelector('.nav-menu');
    if (mobileMenuIcon && navMenu) {
        mobileMenuIcon.addEventListener('click', () => {
            mobileMenuIcon.classList.toggle('active');
            navMenu.classList.toggle('active');
        });
    }
}

/**
 * Initializes all functionalities related to the chatbot.
 */
function initializeChatbot() {
    const chatbotIcon = document.getElementById('chatbot-icon');
    const chatbotWindow = document.getElementById('chatbot-window');
    const closeChatbotBtn = document.getElementById('close-chatbot');
    const chatbotBody = document.getElementById('chatbot-body');
    const chatbotInput = document.getElementById('chatbot-input');
    const chatbotSendBtn = document.getElementById('chatbot-send');

    if (!chatbotIcon || !chatbotWindow) return;

    chatbotIcon.addEventListener('click', () => chatbotWindow.classList.toggle('hidden'));
    closeChatbotBtn.addEventListener('click', () => chatbotWindow.classList.add('hidden'));
    chatbotSendBtn.addEventListener('click', sendMessage);
    chatbotInput.addEventListener('keypress', (e) => { if (e.key === 'Enter') sendMessage(); });

    const openChatbotService = document.getElementById('open-chatbot-from-service');
    if(openChatbotService) {
        openChatbotService.addEventListener('click', function(e){
            e.preventDefault();
            if(chatbotWindow.classList.contains('hidden')) {
                chatbotWindow.classList.remove('hidden');
            }
        });
    }

    function sendMessage() {
        const messageText = chatbotInput.value.trim();
        if (messageText === '') return;
        appendMessage(messageText, 'user');
        chatbotInput.value = '';
        showTypingIndicator();
        fetch('chatbot/chatbot_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `message=${encodeURIComponent(messageText)}`
        }).then(res => res.json()).then(data => {
            removeTypingIndicator();
            appendMessage(data.reply, 'ai');
        }).catch(() => {
            removeTypingIndicator();
            appendMessage('Connection error. Please try again.', 'ai');
        });
    }

    function appendMessage(text, sender) {
        const msg = document.createElement('div');
        msg.classList.add('chat-message', sender);
        msg.innerHTML = text.replace(/\n/g, '<br>');
        chatbotBody.appendChild(msg);
        chatbotBody.scrollTop = chatbotBody.scrollHeight;
    }

    function showTypingIndicator() {
        if(document.getElementById('typing-indicator')) return;
        const el = document.createElement('div');
        el.id = 'typing-indicator';
        el.classList.add('chat-message', 'ai');
        el.innerHTML = '<span>.</span><span>.</span><span>.</span>';
        chatbotBody.appendChild(el);
        chatbotBody.scrollTop = chatbotBody.scrollHeight;
    }

    function removeTypingIndicator() {
        const el = document.getElementById('typing-indicator');
        if (el) el.remove();
    }
}

/**
 * Initializes the live search functionality on the homepage hero section.
 */
function initializeLiveSearch() {
    const heroSearchInput = document.getElementById('hero-search-input');
    const suggestionsBox = document.getElementById('search-suggestions');

    if (!heroSearchInput || !suggestionsBox) return;
    
    heroSearchInput.addEventListener('input', () => {
        const query = heroSearchInput.value;
        if (query.length < 2) {
            suggestionsBox.style.display = 'none';
            return;
        }
        fetch(`live_search.php?query=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(data => {
                suggestionsBox.innerHTML = '';
                if (data.doctors.length > 0 || data.hospitals.length > 0) {
                    suggestionsBox.style.display = 'block';
                    if (data.doctors.length > 0) {
                        suggestionsBox.innerHTML += '<div class="suggestion-header">ডাক্তার</div>';
                        data.doctors.forEach(d => { suggestionsBox.innerHTML += `<a href="${d.url}" class="suggestion-item">${d.name}</a>`; });
                    }
                    if (data.hospitals.length > 0) {
                        suggestionsBox.innerHTML += '<div class="suggestion-header">হাসপাতাল</div>';
                        data.hospitals.forEach(h => { suggestionsBox.innerHTML += `<a href="${h.url}" class="suggestion-item">${h.name}</a>`; });
                    }
                } else {
                    suggestionsBox.style.display = 'none';
                }
            })
            .catch(() => { suggestionsBox.style.display = 'none'; });
    });

    document.addEventListener('click', (e) => {
        if (!heroSearchInput.contains(e.target) && !suggestionsBox.contains(e.target)) {
            suggestionsBox.style.display = 'none';
        }
    });
}

/**
 * Initializes all profile dropdown menus across the site.
 */
function initializeProfileDropdowns() {
    const profileDropdowns = document.querySelectorAll('.profile-dropdown');
    
    profileDropdowns.forEach(dropdown => {
        const profileIcon = dropdown.querySelector('.profile-icon');
        const dropdownContent = dropdown.querySelector('.dropdown-content');

        if(profileIcon && dropdownContent) {
            profileIcon.addEventListener('click', function(event) {
                event.stopPropagation();
                
                // Close other open dropdowns before toggling the current one.
                document.querySelectorAll('.dropdown-content.show').forEach(openDropdown => {
                    if (openDropdown !== dropdownContent) {
                        openDropdown.classList.remove('show');
                    }
                });

                // Toggle the 'show' class to trigger the CSS animation.
                dropdownContent.classList.toggle('show');
            });
        }
    });

    // Add a single event listener to the window to close any open dropdown when clicking outside.
    window.addEventListener('click', function(event) {
        // Check if the click was not on a profile icon.
        if (!event.target.closest('.profile-icon')) {
            document.querySelectorAll('.dropdown-content.show').forEach(openDropdown => {
                openDropdown.classList.remove('show');
            });
        }
    });
}
