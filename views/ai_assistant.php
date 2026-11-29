<?php
require_once APP_ROOT.'/views/partials/icons.php';
$geminiKey = trim((string)(getenv('GEMINI_API_KEY') ?: ''));
$aiKeyConfigured = preg_match('/^[A-Za-z0-9_-]{20,}$/',$geminiKey) === 1;
?>
<section class="page-header ai-page-header">
    <div>
        <p class="eyebrow">HR WORKSPACE</p>
        <h2>AI Assistant</h2>
        <p>Shared AI support for HR I, designed for responsible, human-led HR work.</p>
    </div>
    <span class="ai-preview-badge"><?=icon('chart',15)?> AI chat</span>
</section>

<div class="ai-workspace-grid">
    <section class="card ai-chat-card" aria-labelledby="ai-chat-title">
        <header class="ai-chat-header">
            <span class="ai-avatar"><?=icon('chart',21)?></span>
            <div>
                <h3 id="ai-chat-title">Agnes HR Insights</h3>
                <p>HR I workspace</p>
            </div>
            <button type="button" class="btn btn-secondary ai-clear-button" id="ai-clear-chat"><?=icon('refresh',15)?> New chat</button>
        </header>

        <div class="ai-chat-body" id="ai-chat-log" role="log" aria-live="polite" aria-relevant="additions text">
            <div class="ai-welcome" id="ai-welcome">
                <span class="ai-welcome-mark"><?=icon('chart',24)?></span>
                <p class="eyebrow">YOUR HR INSIGHTS WORKSPACE</p>
                <h2>How can I support your HR work?</h2>
                <p>Ask a general question and get a concise response. No HRMS records are shared with AI, and its answers should not be used to make decisions about specific people.</p>
            </div>

            <div class="ai-prompt-list" aria-label="Example prompts">
                <button type="button" class="ai-prompt-card" data-ai-prompt="What are some practical ways to improve employee onboarding at a school?">
                    <span><?=icon('chart',17)?></span>
                    <div><strong>Improve employee onboarding</strong><small>Get general ideas for a school setting</small></div>
                </button>
                <button type="button" class="ai-prompt-card" data-ai-prompt="What are good practices for organizing a fair and consistent hiring process?">
                    <span><?=icon('briefcase',17)?></span>
                    <div><strong>Plan a fair hiring process</strong><small>Explore consistent recruitment practices</small></div>
                </button>
                <button type="button" class="ai-prompt-card" data-ai-prompt="How can HR teams use AI responsibly while protecting employee privacy?">
                    <span><?=icon('shield',17)?></span>
                    <div><strong>Understand responsible AI use</strong><small>Keep people and human judgment at the center</small></div>
                </button>
            </div>
        </div>

        <form class="ai-composer" id="ai-chat-form" action="<?=e(url('index.php?page=ai_chat_api'))?>" method="post" data-endpoint="<?=e(url('index.php?page=ai_chat_api'))?>" data-csrf-token="<?=e(csrfToken())?>" aria-label="Chat with AI">
            <input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>">
            <label class="sr-only" for="ai-message">Message Agnes HR Insights</label>
            <textarea id="ai-message" name="message" rows="1" maxlength="1200" placeholder="<?= $aiKeyConfigured ? 'Ask a general question...' : 'Configure a valid AI to start chatting...' ?>" required <?= $aiKeyConfigured ? '' : 'disabled' ?>></textarea>
            <button type="submit" class="btn btn-primary" id="ai-send-button" <?= $aiKeyConfigured ? '' : 'disabled' ?>><?=icon('paper-plane',16)?> Send</button>
        </form>
        <p class="ai-chat-status" id="ai-chat-status" role="status" aria-live="polite"></p>
        <p class="ai-composer-note">Only the messages in this chat are sent to AI; no HRMS database records are queried. Do not enter personal or confidential HR information. <a href="https://ai.google.dev/gemini-api/docs/pricing" target="_blank" rel="noopener noreferrer">Google's free-tier terms</a> may allow submitted prompts to be used to improve its products. This conversation is held only in this page's memory and is not saved to the HRMS.</p>
    </section>
</div>
<script src="<?=e(asset('js/ai-assistant.js'))?>" defer></script>
