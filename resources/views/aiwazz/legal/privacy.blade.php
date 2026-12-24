@extends('aiwazz.legal.layout', [
    'title' => 'Privacy Policy',
    'description' => 'How AiWazz Publish collects, uses, stores and deletes your data, including data from Facebook, Instagram and YouTube.',
])

@php($retentionDays = (int) config('trypost.posts.history_retention_days'))
@php($mediaRetentionDays = (int) config('trypost.posts.media_retention_days'))

@section('content')
    <h1>Privacy Policy</h1>
    <p class="legal-meta">Effective date and last updated: 24 December 2026</p>

    <p>
        This Privacy Policy explains how <strong>AiWazz Publish</strong> (<a href="{{ rtrim(config('app.url'), '/') }}/">{{ preg_replace('#^https?://#', '', rtrim(config('app.url'), '/')) }}</a>),
        a social media scheduling service operated by <strong>RadhaMadhav WebStore LLP</strong> ("we", "us", "our"),
        collects, uses, shares, stores and deletes information when you use the service and when you connect
        social media accounts such as Facebook, Instagram and YouTube.
    </p>
    <p>
        Questions? Email <a href="mailto:accounts@radhamadhavwebstore.com">accounts@radhamadhavwebstore.com</a>
        or message us on <a href="https://wa.me/919167696213">WhatsApp</a>.
    </p>

    <h2>1. Information we collect</h2>

    <h3>Your account</h3>
    <ul>
        <li>Name, email address and password (stored only as a secure hash), or the basic profile you share if you sign in with Google or GitHub.</li>
        <li>Settings such as language, time zone, theme and notification preferences.</li>
        <li>Workspaces you create or join, and the members you invite.</li>
    </ul>

    <h3>When you connect Facebook or Instagram</h3>
    <p>When you connect a Facebook Page or an Instagram professional account through Meta's login and permission screen, we receive and store:</p>
    <ul>
        <li><strong>Profile and Page information:</strong> the account or Page ID, name, username and profile picture.</li>
        <li><strong>Access tokens</strong> that Meta issues so we can act for you within the permissions you granted.</li>
        <li><strong>Post content and media</strong> you create, schedule or publish through AiWazz Publish (text, images, videos, captions, first comments), and the IDs and links of the published posts.</li>
        <li><strong>Insights and analytics</strong> for your Page/account and your posts, such as followers, reach, impressions, views, likes, comments, shares and saves.</li>
    </ul>

    <h3>When you connect YouTube</h3>
    <p>When you connect a YouTube channel through Google's permission screen, we receive and store:</p>
    <ul>
        <li><strong>Channel information:</strong> the channel ID, title and avatar.</li>
        <li><strong>OAuth access and refresh tokens</strong> issued by Google.</li>
        <li><strong>Video content</strong> you upload or schedule through AiWazz Publish (video files, titles, descriptions, thumbnails, privacy and other upload settings) and the IDs of published videos.</li>
        <li><strong>Analytics</strong> for your channel and videos, such as views, watch time, likes, comments and subscribers.</li>
    </ul>

    <h3>Other networks</h3>
    <p>If you connect other networks (for example LinkedIn, X, Threads, TikTok or Pinterest), we receive the same kinds of data: profile information, access tokens, the content you publish and the analytics for it.</p>

    <h3>Technical information</h3>
    <p>Our servers record standard technical data such as IP address, browser type, and the date and time of requests, to keep the service secure and to fix problems.</p>

    <h2>2. Why we use it</h2>
    <ul>
        <li><strong>Scheduling and publishing</strong> the posts and videos you ask us to publish, at the times you choose.</li>
        <li><strong>Showing analytics</strong> about your accounts and posts inside the app.</li>
        <li><strong>Running your account:</strong> signing you in, workspaces, collaboration, notifications and emails about your posts (for example when a post is published or fails).</li>
        <li><strong>Support and security:</strong> answering your requests, preventing abuse and keeping the service working.</li>
    </ul>
    <p>We only use data from Facebook, Instagram and YouTube to provide these features to you. We do not use it for any other purpose.</p>

    <h2>3. We do not sell your data or use it for advertising</h2>
    <p>
        We <strong>do not sell</strong>, rent or trade your personal information or any data received from Facebook, Instagram, YouTube
        or other networks. We <strong>do not use it for advertising</strong>, ad targeting or profiling, and we do not share it with
        data brokers or advertisers.
    </p>
    <p>
        AiWazz Publish's use and transfer of information received from Google APIs adheres to the
        <a href="https://developers.google.com/terms/api-services-user-data-policy">Google API Services User Data Policy</a>,
        including the Limited Use requirements.
    </p>

    <h2>4. Who can access your data</h2>
    <ul>
        <li><strong>You and your workspace members:</strong> people you invite to a workspace can see and work with its channels, posts and analytics, according to the role you give them.</li>
        <li><strong>Our team:</strong> a small number of authorised RadhaMadhav WebStore LLP staff, only when needed to provide support, fix problems or keep the service secure.</li>
        <li><strong>The networks you publish to:</strong> we send your content to Facebook, Instagram, YouTube or the other networks you choose, because that is what you ask us to do.</li>
        <li><strong>Service providers</strong> that run the service for us (server hosting and email delivery), under confidentiality obligations and only to provide the service.</li>
        <li><strong>Apps you connect yourself:</strong> if you connect an AI assistant or an API key to your workspace, it can access your workspace data within the access you grant. If you use an optional AI writing feature, the text you submit is sent to the AI provider only to generate the answer.</li>
        <li><strong>Legal reasons:</strong> when required by law or a valid legal request.</li>
    </ul>

    <h2>5. Storage, security and retention</h2>
    <ul>
        <li>Data is stored on servers we control. Connections use HTTPS, passwords are hashed, and access to production systems is limited to authorised staff.</li>
        <li><strong>Access tokens</strong> are kept until you disconnect the account (or delete your workspace or account). Disconnecting deletes them.</li>
        <li><strong>Published posts and their media</strong> are kept for a limited time: @if ($mediaRetentionDays > 0 && $mediaRetentionDays < $retentionDays)the media files are deleted automatically {{ $mediaRetentionDays }} {{ Str::plural('day', $mediaRetentionDays) }} after publication and the posts {{ $retentionDays }} days after publication.@else they are deleted automatically {{ $retentionDays }} days after publication.@endif Temporary uploads that are never attached to a post are deleted within 24 hours; files you keep in your workspace's media library stay until you delete them.</li>
        <li><strong>Analytics</strong> already collected stay in your workspace's history after you disconnect a channel (no longer linked to it, and no new data is collected). They are deleted when you delete the workspace or your account, or when you ask us to delete them. YouTube data is the exception: it is deleted within 30 days (see section 7).</li>
        <li><strong>Your account data</strong> is kept until you delete your account.</li>
        <li>Server logs and backups are kept for a short period and then overwritten.</li>
    </ul>

    <h2>6. Disconnecting accounts and revoking access</h2>
    <ol>
        <li><strong>In AiWazz Publish:</strong> open <em>Settings → Channels</em>, choose the channel and click <em>Disconnect</em>. This deletes the stored tokens, the channel's profile information and its posts in AiWazz Publish, and stops all further data collection.</li>
        <li><strong>Facebook and Instagram:</strong> on Facebook go to <em>Settings &amp; privacy → Settings → Business integrations</em> (<a href="https://www.facebook.com/settings?tab=business_tools">facebook.com/settings?tab=business_tools</a>) and remove AiWazz Publish. On Instagram go to <em>Settings → Apps and websites</em>.</li>
        <li><strong>YouTube / Google:</strong> visit <a href="https://myaccount.google.com/permissions">myaccount.google.com/permissions</a> and remove AiWazz Publish's access.</li>
    </ol>
    <p>To delete your data completely, see our <a href="{{ route('aiwazz.legal.data-deletion') }}">Data Deletion instructions</a>.</p>

    <h2>7. YouTube API Services</h2>
    <div class="legal-note">
        <p>
            AiWazz Publish uses <strong>YouTube API Services</strong> to upload and publish videos and to show channel and video analytics.
            By connecting a YouTube channel you agree to be bound by the
            <a href="https://www.youtube.com/t/terms">YouTube Terms of Service</a>. Google's handling of your data is described in the
            <a href="https://policies.google.com/privacy">Google Privacy Policy</a>.
        </p>
        <p>
            AiWazz Publish's use of information received from Google APIs adheres to the
            <a href="https://developers.google.com/terms/api-services-user-data-policy">Google API Services User Data Policy</a>,
            including the Limited Use requirements.
        </p>
    </div>
    <p><strong>YouTube data we access:</strong></p>
    <ul>
        <li><strong>Your channel:</strong> its ID, name and thumbnail.</li>
        <li><strong>Your videos:</strong> the videos we upload for you and their status (for example processing or published), and basic details of the other videos on your channel (ID, title or description, thumbnail, length and publish date) so we can show their analytics.</li>
        <li><strong>Basic analytics for your own channel and videos:</strong> such as views, watch time, likes, comments, shares and subscribers.</li>
    </ul>
    <p>
        We <strong>never sell</strong> YouTube data and <strong>never share it</strong> with anyone, apart from the limited access
        described in section 4 that is needed to run the service for you.
    </p>
    <p>
        <strong>Deletion:</strong> stored YouTube data, including analytics, is deleted within <strong>30 days</strong> of you disconnecting the channel,
        revoking our access at <a href="https://myaccount.google.com/permissions">https://myaccount.google.com/permissions</a>,
        or sending us a deletion request.
    </p>

    <h2>8. Cookies</h2>
    <p>
        We use only the cookies needed to run the service: a session cookie that keeps you signed in, a security token that protects forms (CSRF),
        an optional "remember me" cookie, and small cookies that remember interface choices such as the sidebar state. We do not use advertising
        or third-party tracking cookies.
    </p>

    <h2>9. Your rights</h2>
    <p>
        You can access and update your information in the app, delete your content, disconnect accounts at any time, and delete your
        account. You can also ask us for a copy of your data, a correction or deletion by emailing
        <a href="mailto:accounts@radhamadhavwebstore.com">accounts@radhamadhavwebstore.com</a>. We reply within 30 days.
    </p>

    <h2>10. Children</h2>
    <p>AiWazz Publish is only for people aged 18 or over. It is not intended for children (anyone under 18), and we do not knowingly collect their data. If you believe a child has given us data, contact us and we will delete it.</p>

    <h2>11. Changes to this policy</h2>
    <p>We may update this policy. We will change the "Effective date and last updated" date above and, for important changes, tell you by email or in the app before they take effect.</p>

    <h2>12. Contact</h2>
    <p>
        RadhaMadhav WebStore LLP<br>
        Email: <a href="mailto:accounts@radhamadhavwebstore.com">accounts@radhamadhavwebstore.com</a><br>
        WhatsApp: <a href="https://wa.me/919167696213">wa.me/919167696213</a>
    </p>
@endsection
