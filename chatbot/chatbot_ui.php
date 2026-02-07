<!-- Chatbot Icon -->
<div id="chatbot-icon">
    <img src="chatbot/img/medibuddy_icon.svg" alt="Chatbot">
</div>

<!-- Chatbot Window -->
<div id="chatbot-window" class="hidden">
    <div class="chatbot-header">
        <div class="chatbot-avatar">
            <img src="chatbot/img/medibuddy_icon.svg" alt="Avatar">
        </div>
        <div class="chatbot-title">
            <h3>MediBuddy</h3>
            <p>আপনার স্বাস্থ্য সহকারী</p>
        </div>
        <button id="close-chatbot">✕</button>
    </div>
    <div id="chatbot-body" class="chatbot-body">
        <!-- Initial welcome message -->
        <div class="chat-message ai">
            আমি আপনার স্বাস্থ্য সহকারী MediBuddy। আমি কিভাবে আপনাকে সাহায্য করতে পারি? <br>
            আপনি লক্ষণ, ডাক্তার বা হাসপাতাল সম্পর্কে জিজ্ঞাসা করতে পারেন।
        </div>
    </div>
    <div class="chatbot-footer">
        <input type="text" id="chatbot-input" placeholder="এখানে মেসেজ লিখুন...">
        <button id="chatbot-send">পাঠান</button>
    </div>
</div>
