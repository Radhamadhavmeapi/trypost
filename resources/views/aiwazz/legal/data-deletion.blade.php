@extends('aiwazz.legal.layout', [
    'title' => 'Data Deletion',
    'description' => 'How to delete your data from AiWazz Publish, including data received from Facebook, Instagram and YouTube.',
])

@section('content')
    <h1>Data Deletion Instructions</h1>
    <p class="legal-meta">Last updated: 24 December 2026</p>

    <p>
        You can delete the data that <strong>AiWazz Publish</strong> (operated by RadhaMadhav WebStore LLP) holds about you at any time,
        including data we received from Facebook, Instagram and YouTube. Choose the option that fits what you want to remove.
    </p>

    <h2>Option 1: Disconnect a channel</h2>
    <p>Removes one connected Facebook Page, Instagram account, YouTube channel or other network: its access tokens, profile information and all of its posts in AiWazz Publish. We stop collecting any data from it. Analytics collected before you disconnect stay in the workspace's history until you delete the workspace (Option 2) or ask us (Option 4), except YouTube data, which is deleted within 30 days.</p>
    <ol>
        <li>Sign in at <a href="{{ rtrim(config('app.url'), '/') }}/login">{{ preg_replace('#^https?://#', '', rtrim(config('app.url'), '/').'/login') }}</a>.</li>
        <li>Open <strong>Settings → Channels</strong>.</li>
        <li>Find the channel, open its menu and click <strong>Disconnect</strong>.</li>
        <li>Type <em>disconnect</em> to confirm.</li>
    </ol>
    <p>
        To also remove our app's access on the network's side: on Facebook go to
        <a href="https://www.facebook.com/settings?tab=business_tools">Settings &amp; privacy → Settings → Business integrations</a> and remove
        AiWazz Publish; on Instagram go to <em>Settings → Apps and websites</em>; for YouTube visit
        <a href="https://myaccount.google.com/permissions">myaccount.google.com/permissions</a>.
    </p>

    <h2>Option 2: Delete a workspace</h2>
    <p>Removes a workspace and everything in it (its channels, posts, media and analytics).</p>
    <ol>
        <li>Open <strong>Settings → Workspace</strong>.</li>
        <li>Scroll to the bottom and click <strong>Delete workspace</strong>, then confirm.</li>
    </ol>

    <h2>Option 3: Delete your account</h2>
    <p>Removes your account and all of its data.</p>
    <ol>
        <li>Open <strong>Settings → Profile</strong>.</li>
        <li>Click <strong>Delete account</strong> and confirm with your password or email address.</li>
    </ol>

    <h2>Option 4: Email us</h2>
    <p>If you can't sign in, or you want us to do it for you:</p>
    <ol>
        <li>Email <a href="mailto:accounts@radhamadhavwebstore.com?subject=Data%20deletion%20request">accounts@radhamadhavwebstore.com</a> with the subject <strong>"Data deletion request"</strong>.</li>
        <li>Send it from the email address of your AiWazz Publish account, and tell us which channels or data you want deleted (or "everything").</li>
        <li>We confirm the request and <strong>complete the deletion within 30 days</strong>, then email you when it's done.</li>
    </ol>
    <p>You can also reach us on <a href="https://wa.me/919167696213">WhatsApp</a> for help with your request.</p>

    <h2>What gets deleted</h2>
    <p>Deleting a workspace or your account, or an emailed request for "everything", deletes all of the following. Disconnecting a channel deletes all of it except past analytics (see Option 1); for YouTube, the analytics are deleted too.</p>
    <ul>
        <li><strong>Access tokens</strong> for the disconnected Facebook, Instagram, YouTube or other accounts, so we can no longer act on them.</li>
        <li><strong>Profile and Page/channel information</strong> we stored (IDs, names, usernames, profile pictures).</li>
        <li><strong>Posts and media</strong> stored in AiWazz Publish for those accounts: drafts, scheduled posts, published history, and their images and videos.</li>
        <li><strong>Insights and analytics</strong> we collected for those accounts.</li>
        <li>When you delete your account: your profile, settings, workspaces you own and their members' access.</li>
    </ul>
    <p>
        <strong>YouTube data is deleted within 30 days</strong> of you disconnecting the channel, revoking our access at
        <a href="https://myaccount.google.com/permissions">https://myaccount.google.com/permissions</a>, or sending us a deletion request.
    </p>
    <div class="legal-note">
        <p>
            Posts that were already published on Facebook, Instagram, YouTube or another network <strong>stay on that network</strong>.
            Delete them there if you want them removed. Copies in our backups are overwritten within a short period after deletion.
        </p>
    </div>

    <h2>Questions</h2>
    <p>
        Read our <a href="{{ route('aiwazz.legal.privacy') }}">Privacy Policy</a> or contact RadhaMadhav WebStore LLP at
        <a href="mailto:accounts@radhamadhavwebstore.com">accounts@radhamadhavwebstore.com</a>.
    </p>
@endsection
