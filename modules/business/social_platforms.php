<?php
/**
 * social_platforms.php
 * Comprehensive registry and helper for Business Social Media Links in ReviewFlow AI.
 */

class SocialPlatforms {

    /**
     * Get the full list of all supported social media platforms.
     * 
     * @return array
     */
    public static function getAll(): array {
        return [
            // ── Primary Social Networks ──
            'facebook' => [
                'name' => 'Facebook',
                'category' => 'Social Networks',
                'placeholder' => 'https://facebook.com/yourbusiness',
                'hint' => 'Facebook Page or Profile URL',
                'brand_color' => '#1877F2',
                'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>'
            ],
            'instagram' => [
                'name' => 'Instagram',
                'category' => 'Social Networks',
                'placeholder' => 'https://instagram.com/yourbusiness or @handle',
                'hint' => 'Instagram Profile URL or @handle',
                'brand_color' => '#E4405F',
                'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>'
            ],
            'twitter' => [
                'name' => 'X (Twitter)',
                'category' => 'Social Networks',
                'placeholder' => 'https://x.com/yourbusiness or @handle',
                'hint' => 'X / Twitter Profile URL or @handle',
                'brand_color' => '#000000',
                'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>'
            ],
            'linkedin' => [
                'name' => 'LinkedIn',
                'category' => 'Social Networks',
                'placeholder' => 'https://linkedin.com/company/yourbusiness',
                'hint' => 'LinkedIn Company Page or Personal Profile',
                'brand_color' => '#0A66C2',
                'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M19 0h-14c-2.761 0-5 2.239-5 5v14c0 2.761 2.239 5 5 5h14c2.762 0 5-2.239 5-5v-14c0-2.761-2.238-5-5-5zm-11 19h-3v-11h3v11zm-1.5-12.268c-.966 0-1.75-.79-1.75-1.764s.784-1.764 1.75-1.764 1.75.79 1.75 1.764-.783 1.764-1.75 1.764zm13.5 12.268h-3v-5.604c0-3.368-4-3.113-4 0v5.604h-3v-11h3v1.765c1.396-2.586 7-2.777 7 2.476v6.759z"/></svg>'
            ],
            'threads' => [
                'name' => 'Threads',
                'category' => 'Social Networks',
                'placeholder' => 'https://threads.net/@yourbusiness',
                'hint' => 'Meta Threads Profile URL',
                'brand_color' => '#000000',
                'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12.186 24h-.007c-3.581-.024-6.334-1.205-8.184-3.509C2.26 18.3 1.42 15.11 1.49 11.009c.076-4.526 1.635-7.989 4.634-10.294C8.75 1 11.968 0 15.696 0c3.558 0 6.678.963 9.022 2.784 2.213 1.718 3.527 4.195 3.699 6.974.17 2.748-.68 5.275-2.395 7.114-1.602 1.718-3.834 2.668-6.452 2.747-.074.002-.15.003-.225.003-2.128 0-3.89-.607-5.094-1.755-.838-.8-1.372-1.876-1.545-3.111.458-.152.923-.284 1.393-.393.303 1.637 1.487 3.328 4.246 3.328.064 0 .128-.001.192-.003 1.936-.058 3.541-.758 4.641-2.023 1.258-1.447 1.884-3.411 1.761-5.529-.133-2.298-1.222-4.321-3.067-5.694-1.956-1.457-4.606-2.227-7.662-2.227-3.176 0-5.877.838-8.028 2.491-2.484 1.91-3.774 4.81-3.714 8.62.062 3.937.893 6.643 2.47 8.043 1.464 1.3 3.655 2.052 6.513 2.235.539.034 1.08.051 1.619.051 2.259 0 4.293-.314 6.046-.934.331-.117.697.06.814.391.117.331-.06.697-.391.814-1.921.68-4.148 1.023-6.619 1.023z"/></svg>'
            ],

            // ── Video & Media ──
            'youtube' => [
                'name' => 'YouTube',
                'category' => 'Video & Media',
                'placeholder' => 'https://youtube.com/@yourbusiness',
                'hint' => 'YouTube Channel or Video URL',
                'brand_color' => '#FF0000',
                'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>'
            ],
            'tiktok' => [
                'name' => 'TikTok',
                'category' => 'Video & Media',
                'placeholder' => 'https://tiktok.com/@yourbusiness or @handle',
                'hint' => 'TikTok Profile URL or @handle',
                'brand_color' => '#000000',
                'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.24 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>'
            ],
            'pinterest' => [
                'name' => 'Pinterest',
                'category' => 'Video & Media',
                'placeholder' => 'https://pinterest.com/yourbusiness',
                'hint' => 'Pinterest Business or Board URL',
                'brand_color' => '#BD081C',
                'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 0c-6.627 0-12 5.372-12 12 0 5.084 3.163 9.426 7.627 11.174-.105-.949-.2-2.405.042-3.441.218-.937 1.407-5.965 1.407-5.965s-.359-.719-.359-1.782c0-1.668.967-2.914 2.171-2.914 1.023 0 1.518.769 1.518 1.69 0 1.029-.655 2.568-.994 3.995-.283 1.194.599 2.169 1.777 2.169 2.133 0 3.772-2.249 3.772-5.495 0-2.873-2.064-4.882-5.012-4.882-3.414 0-5.418 2.561-5.418 5.207 0 1.031.397 2.138.893 2.738.098.119.112.224.083.345-.09.375-.291 1.199-.332 1.357-.053.211-.174.256-.402.154-1.498-.697-2.435-2.887-2.435-4.647 0-3.785 2.75-7.262 7.929-7.262 4.163 0 7.398 2.967 7.398 6.931 0 4.136-2.607 7.464-6.227 7.464-1.216 0-2.359-.631-2.75-1.378l-.748 2.853c-.271 1.043-1.002 2.35-1.492 3.146 1.124.347 2.317.535 3.554.535 6.627 0 12-5.373 12-12 0-6.628-5.373-12-12-12z"/></svg>'
            ],
            'snapchat' => [
                'name' => 'Snapchat',
                'category' => 'Video & Media',
                'placeholder' => 'https://snapchat.com/add/yourbusiness',
                'hint' => 'Snapchat Public Profile URL',
                'brand_color' => '#FFFC00',
                'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12.203.003c-4.498.056-7.57 3.076-7.79 7.648-.052 1.08.136 2.502.48 3.385.244.627.464.996.347 1.32-.142.396-.688.756-1.32 1.094-.658.353-1.493.856-1.57 1.696-.062.678.47 1.238 1.156 1.57.942.457 2.074.457 2.923.771.503.186.745.54 1.036 1.156.495 1.05 1.407 1.725 2.68 1.986.726.15 1.49.07 2.228-.01.764-.083 1.512-.164 2.255.08.77.253 1.442.805 2.26 1.077.56.186 1.173.186 1.734-.01 1.127-.393 1.93-1.196 2.39-2.31.25-.607.47-.94.945-1.11.833-.3 1.94-.3 2.87-.75.67-.32 1.19-.87 1.13-1.54-.07-.82-.89-1.32-1.54-1.67-.62-.33-1.16-.69-1.3-1.07-.11-.32.1-.69.34-1.3.34-.86.53-2.27.48-3.33-.22-4.57-3.29-7.59-7.79-7.65z"/></svg>'
            ],

            // ── Messaging & Direct Contact ──
            'whatsapp' => [
                'name' => 'WhatsApp',
                'category' => 'Messaging & Chat',
                'placeholder' => 'https://wa.me/1234567890 or phone with country code',
                'hint' => 'Direct WhatsApp chat link or phone number',
                'brand_color' => '#25D366',
                'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>'
            ],
            'telegram' => [
                'name' => 'Telegram',
                'category' => 'Messaging & Chat',
                'placeholder' => 'https://t.me/yourbusiness or @handle',
                'hint' => 'Telegram Channel, Group, or User Link',
                'brand_color' => '#26A5E4',
                'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg>'
            ],
            'discord' => [
                'name' => 'Discord',
                'category' => 'Messaging & Chat',
                'placeholder' => 'https://discord.gg/yourinvite',
                'hint' => 'Discord Server or Community Invite',
                'brand_color' => '#5865F2',
                'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M20.317 4.37a19.791 19.791 0 0 0-4.885-1.515.074.074 0 0 0-.079.037c-.21.375-.444.864-.608 1.25a18.27 18.27 0 0 0-5.487 0 12.64 12.64 0 0 0-.617-1.25.077.077 0 0 0-.079-.037A19.736 19.736 0 0 0 3.677 4.37a.07.07 0 0 0-.032.027C.533 9.046-.32 13.58.099 18.057a.082.082 0 0 0 .031.057 19.9 19.9 0 0 0 5.993 3.03.078.078 0 0 0 .084-.028c.462-.63.874-1.295 1.226-1.994.021-.041.001-.09-.041-.106a13.107 13.107 0 0 1-1.872-.892.077.077 0 0 1-.008-.128 10.2 10.2 0 0 0 .372-.292.074.074 0 0 1 .077-.01c3.929 1.793 8.18 1.793 12.061 0a.074.074 0 0 1 .078.01c.12.098.246.198.373.292a.077.077 0 0 1-.006.127 12.299 12.299 0 0 1-1.873.894.077.077 0 0 0-.041.107c.36.698.772 1.362 1.225 1.993a.076.076 0 0 0 .084.028 19.839 19.839 0 0 0 6.002-3.03.077.077 0 0 0 .032-.054c.5-5.177-.838-9.674-3.549-13.66a.061.061 0 0 0-.031-.028zM8.02 15.33c-1.183 0-2.157-1.085-2.157-2.419 0-1.333.956-2.419 2.157-2.419 1.21 0 2.176 1.096 2.157 2.42 0 1.333-.956 2.418-2.157 2.418zm7.975 0c-1.183 0-2.157-1.085-2.157-2.419 0-1.333.955-2.419 2.157-2.419 1.21 0 2.176 1.096 2.157 2.42 0 1.333-.946 2.418-2.157 2.418z"/></svg>'
            ],

            // ── Reviews & Local Discovery ──
            'google' => [
                'name' => 'Google Maps',
                'category' => 'Local & Reviews',
                'placeholder' => 'https://maps.google.com/?cid=... or Place URL',
                'hint' => 'Google Business Profile / Maps Link',
                'brand_color' => '#4285F4',
                'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 0C7.31 0 3.5 3.81 3.5 8.5c0 5.25 7.05 14.34 7.74 15.22a1 1 0 0 0 1.52 0c.69-.88 7.74-9.97 7.74-15.22C20.5 3.81 16.69 0 12 0zm0 12.5a4 4 0 1 1 0-8 4 4 0 0 1 0 8z"/></svg>'
            ],
            'yelp' => [
                'name' => 'Yelp',
                'category' => 'Local & Reviews',
                'placeholder' => 'https://yelp.com/biz/yourbusiness',
                'hint' => 'Yelp Business Page URL',
                'brand_color' => '#D32323',
                'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12.271 13.916l1.396 4.304a.972.972 0 0 0 1.344.577l2.84-1.503a.965.965 0 0 0 .445-1.29l-2.457-3.84a.971.971 0 0 0-1.297-.373l-2.271 2.125zm-2.03-1.674L5.94 13.64a.97.97 0 0 0-.58 1.343l1.503 2.84a.966.966 0 0 0 1.29.445l3.837-2.458a.97.97 0 0 0 .373-1.297l-2.122-2.271zm.394-2.593L6.331 5.345a.968.968 0 0 0-1.296-.372L2.196 6.476a.972.972 0 0 0-.445 1.291l2.458 3.839a.97.97 0 0 0 1.297.373l5.129-2.33zm2.593-.393l4.304-1.397a.97.97 0 0 0 .577-1.343l-1.504-2.84a.966.966 0 0 0-1.29-.445l-3.84 2.458a.97.97 0 0 0-.372 1.297l2.125 2.27zm-1.674 2.03l2.33-5.129a.97.97 0 0 0-.373-1.296L10.68.416a.968.968 0 0 0-1.291.445L6.93 4.701a.97.97 0 0 0 .373 1.297l4.251 1.288z"/></svg>'
            ],
            'tripadvisor' => [
                'name' => 'TripAdvisor',
                'category' => 'Local & Reviews',
                'placeholder' => 'https://tripadvisor.com/...',
                'hint' => 'TripAdvisor Business Listing URL',
                'brand_color' => '#00AF87',
                'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 4.5a16.5 16.5 0 0 0-9.5 3l.6 1.4A15 15 0 0 1 12 6c3.4 0 6.5 1.1 8.9 2.9l.6-1.4A16.5 16.5 0 0 0 12 4.5zM4.5 9.5a5.5 5.5 0 1 0 5.4 6.5 4.5 4.5 0 0 1 4.2 0 5.5 5.5 0 1 0 5.4-6.5A13.5 13.5 0 0 0 12 8a13.5 13.5 0 0 0-7.5 1.5zm1 5.5a4 4 0 1 1 8 0 4 4 0 0 1-8 0zm13 0a4 4 0 1 1 8 0 4 4 0 0 1-8 0zm-11 0a2 2 0 1 0 4 0 2 2 0 0 0-4 0zm13 0a2 2 0 1 0 4 0 2 2 0 0 0-4 0z"/></svg>'
            ],

            // ── Communities & Web Presence ──
            'reddit' => [
                'name' => 'Reddit',
                'category' => 'Communities & Web',
                'placeholder' => 'https://reddit.com/r/yourcommunity or u/username',
                'hint' => 'Subreddit or Profile URL',
                'brand_color' => '#FF4500',
                'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0zm5.01 4.744c.688 0 1.25.561 1.25 1.249a1.25 1.25 0 0 1-2.498.056l-2.597-.547-.8 3.747c1.824.07 3.48.632 4.674 1.488.308-.309.73-.491 1.207-.491.968 0 1.754.786 1.754 1.754 0 .716-.435 1.333-1.01 1.614a3.111 3.111 0 0 1 .042.52c0 2.694-3.13 4.87-7.004 4.87-3.874 0-7.004-2.176-7.004-4.87 0-.183.015-.366.043-.534A1.748 1.748 0 0 1 4.028 12c0-.968.786-1.754 1.754-1.754.463 0 .898.196 1.207.49 1.207-.883 2.878-1.43 4.744-1.487l.885-4.182a.342.342 0 0 1 .14-.197.35.35 0 0 1 .238-.042l2.906.617a1.214 1.214 0 0 1 1.108-.702zM9.25 12C8.561 12 8 12.562 8 13.25c0 .687.561 1.248 1.25 1.248.687 0 1.248-.561 1.248-1.249 0-.688-.561-1.249-1.249-1.249zm5.5 0c-.687 0-1.248.561-1.248 1.25 0 .687.561 1.248 1.249 1.248.688 0 1.249-.561 1.249-1.249 0-.687-.562-1.249-1.25-1.249zm-5.466 3.99a.327.327 0 0 0-.231.094.33.33 0 0 0 0 .463c.842.842 2.484.913 2.961.913.477 0 2.105-.056 2.961-.913a.361.361 0 0 0 .029-.463.33.33 0 0 0-.464 0c-.547.533-1.684.73-2.512.73-.828 0-1.979-.197-2.512-.73a.326.326 0 0 0-.232-.095z"/></svg>'
            ],
            'website' => [
                'name' => 'Official Website',
                'category' => 'Communities & Web',
                'placeholder' => 'https://yourbusiness.com',
                'hint' => 'Business Website, Blog, or Landing Page',
                'brand_color' => '#34A853',
                'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>'
            ],
            'github' => [
                'name' => 'GitHub',
                'category' => 'Communities & Web',
                'placeholder' => 'https://github.com/yourbusiness',
                'hint' => 'GitHub Organization or Repository URL',
                'brand_color' => '#181717',
                'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 0C5.37 0 0 5.37 0 12c0 5.31 3.435 9.795 8.205 11.385.6.105.825-.255.825-.57 0-.285-.015-1.23-.015-2.235-3.015.555-3.795-.735-4.035-1.41-.135-.345-.72-1.41-1.23-1.695-.42-.225-1.02-.78-.015-.795.945-.015 1.62.87 1.845 1.23 1.08 1.815 2.805 1.305 3.495.99.105-.78.42-1.305.765-1.605-2.67-.3-5.46-1.335-5.46-5.925 0-1.305.465-2.385 1.23-3.225-.12-.3-.54-1.53.12-3.18 0 0 1.005-.315 3.3 1.23.96-.27 1.98-.405 3-.405s2.04.135 3 .405c2.295-1.56 3.3-1.23 3.3-1.23.66 1.65.24 2.88.12 3.18.765.84 1.23 1.905 1.23 3.225 0 4.605-2.805 5.625-5.475 5.925.435.375.81 1.095.81 2.22 0 1.605-.015 2.895-.015 3.3 0 .315.225.69.825.57A12.02 12.02 0 0 0 24 12c0-6.63-5.37-12-12-12z"/></svg>'
            ],
            'medium' => [
                'name' => 'Medium',
                'category' => 'Communities & Web',
                'placeholder' => 'https://medium.com/@yourbusiness',
                'hint' => 'Medium Publication or Article Profile',
                'brand_color' => '#000000',
                'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M13.54 12a6.8 6.8 0 0 1-6.77 6.82A6.8 6.8 0 0 1 0 12a6.8 6.8 0 0 1 6.77-6.82A6.8 6.8 0 0 1 13.54 12zM20.96 12c0 3.54-1.51 6.42-3.38 6.42-1.87 0-3.39-2.88-3.39-6.42s1.52-6.42 3.39-6.42 3.38 2.88 3.38 6.42M24 12c0 3.17-.53 5.75-1.19 5.75-.66 0-1.19-2.58-1.19-5.75s.53-5.75 1.19-5.75C23.47 6.25 24 8.83 24 12z"/></svg>'
            ],
            'twitch' => [
                'name' => 'Twitch',
                'category' => 'Communities & Web',
                'placeholder' => 'https://twitch.tv/yourbusiness',
                'hint' => 'Twitch Streamer or Channel URL',
                'brand_color' => '#9146FF',
                'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M11.571 4.714h1.715v5.143H11.57zm4.715 0H18v5.143h-1.714zM6 0L1.714 4.286v15.428h5.143V24l4.286-4.286h3.428L22.286 12V0zm14.571 11.143l-3.428 3.428h-3.429l-3 3v-3H6.857V1.714h13.714Z"/></svg>'
            ]
        ];
    }

    /**
     * Group platforms by category for clean user-friendly presentation.
     * 
     * @return array
     */
    public static function getGrouped(): array {
        $all = self::getAll();
        $grouped = [];
        foreach ($all as $key => $meta) {
            $cat = $meta['category'] ?? 'Other';
            if (!isset($grouped[$cat])) {
                $grouped[$cat] = [];
            }
            $grouped[$cat][$key] = $meta;
        }
        return $grouped;
    }

    /**
     * Normalize and sanitize a submitted profile link.
     * 
     * @param string $key
     * @param string $input
     * @return string Valid URL or empty string
     */
    public static function normalizeUrl(string $key, ?string $input): string {
        if ($input === null) {
            return '';
        }
        $val = trim($input);
        if ($val === '') {
            return '';
        }

        // Handle platform-specific shorthand inputs
        switch ($key) {
            case 'whatsapp':
                // Check if user entered phone number instead of URL
                if (preg_match('/^(\+?[0-9\s\-\(\)]+)$/', $val)) {
                    $digitsOnly = preg_replace('/[^0-9]/', '', $val);
                    if (!empty($digitsOnly)) {
                        return 'https://wa.me/' . $digitsOnly;
                    }
                }
                break;

            case 'instagram':
                if (strpos($val, '@') === 0) {
                    return 'https://instagram.com/' . ltrim($val, '@');
                }
                break;

            case 'twitter':
                if (strpos($val, '@') === 0) {
                    return 'https://x.com/' . ltrim($val, '@');
                }
                break;

            case 'threads':
                if (strpos($val, '@') === 0) {
                    return 'https://threads.net/' . $val;
                }
                break;

            case 'tiktok':
                if (strpos($val, '@') === 0) {
                    return 'https://tiktok.com/' . $val;
                }
                break;

            case 'telegram':
                if (strpos($val, '@') === 0) {
                    return 'https://t.me/' . ltrim($val, '@');
                }
                break;

            case 'reddit':
                if (strpos($val, 'r/') === 0 || strpos($val, 'u/') === 0) {
                    return 'https://reddit.com/' . $val;
                }
                break;
        }

        // If scheme is missing (e.g. facebook.com/mybiz or www.mybiz.com), prepend https://
        if (!preg_match('#^https?://#i', $val)) {
            $val = 'https://' . ltrim($val, '/');
        }

        // Validate as URL
        if (filter_var($val, FILTER_VALIDATE_URL) || preg_match('#^https?://[a-zA-Z0-9\-\.]+\.[a-zA-Z]{2,}(/.*)?$#i', $val)) {
            return $val;
        }

        return '';
    }

    /**
     * Extract active, non-empty links for public review flow display.
     * 
     * @param mixed $socialLinksJsonOrArray
     * @return array
     */
    public static function getActiveLinks($socialLinksJsonOrArray): array {
        $links = [];
        if (is_string($socialLinksJsonOrArray) && !empty(trim($socialLinksJsonOrArray))) {
            $decoded = json_decode($socialLinksJsonOrArray, true);
            if (is_array($decoded)) {
                $links = $decoded;
            } else {
                // Resilient regex recovery fallback for partially truncated JSON
                if (preg_match_all('/"([a-zA-Z0-9_\-]+)"\s*:\s*(?:"([^"]+)"|{\s*"url"\s*:\s*"([^"]+)")/', $socialLinksJsonOrArray, $m, PREG_SET_ORDER)) {
                    foreach ($m as $match) {
                        $pKey = $match[1];
                        $pUrl = !empty($match[2]) ? $match[2] : (!empty($match[3]) ? $match[3] : '');
                        if (!empty($pUrl)) {
                            $links[$pKey] = stripslashes($pUrl);
                        }
                    }
                }
            }
        } elseif (is_array($socialLinksJsonOrArray)) {
            $links = $socialLinksJsonOrArray;
        }

        if (empty($links)) {
            return [];
        }

        $allPlatforms = self::getAll();
        $active = [];

        foreach ($allPlatforms as $key => $meta) {
            if (!empty($links[$key])) {
                $rawVal = $links[$key];
                $url = '';
                if (is_array($rawVal) && !empty($rawVal['url'])) {
                    $url = trim((string)$rawVal['url']);
                } elseif (is_string($rawVal)) {
                    $url = trim($rawVal);
                }

                if (!empty($url)) {
                    if (!preg_match('#^https?://#i', $url)) {
                        $url = 'https://' . ltrim($url, '/');
                    }

                    $active[$key] = [
                        'key'         => $key,
                        'name'        => $meta['name'],
                        'url'         => $url,
                        'svg'         => $meta['svg'],
                        'brand_color' => $meta['brand_color'] ?? '#34A853'
                    ];
                }
            }
        }

        return $active;
    }
}

