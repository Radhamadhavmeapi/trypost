@extends('aiwazz.legal.layout', [
    'title' => 'Terms of Service',
    'description' => 'The terms for using AiWazz Publish, the social media scheduling service by RadhaMadhav WebStore LLP.',
])

@section('content')
    <h1>Terms of Service</h1>
    <p class="legal-meta">Last updated: 24 December 2026</p>

    <p>
        These Terms of Service ("Terms") govern your use of <strong>AiWazz Publish</strong>
        (<a href="{{ rtrim(config('app.url'), '/') }}/">{{ preg_replace('#^https?://#', '', rtrim(config('app.url'), '/')) }}</a>), a service for planning, scheduling and publishing
        social media posts, operated by <strong>RadhaMadhav WebStore LLP</strong> ("we", "us", "our"). By creating an account or using the
        service you agree to these Terms and to our <a href="{{ route('aiwazz.legal.privacy') }}">Privacy Policy</a>.
        If you don't agree, please don't use the service.
    </p>

    <h2>1. The service</h2>
    <p>
        AiWazz Publish lets you connect social media accounts (such as Facebook, Instagram and YouTube), create and schedule posts,
        publish them, and see analytics. We may improve, change or discontinue features from time to time.
    </p>

    <h2>2. YouTube and other platforms</h2>
    <div class="legal-note">
        <p>
            AiWazz Publish uses YouTube API Services. By connecting a YouTube channel you agree to the YouTube Terms of Service
            (<a href="https://www.youtube.com/t/terms">https://www.youtube.com/t/terms</a>). Google's use of data is governed by the
            <a href="https://policies.google.com/privacy">Google Privacy Policy</a>.
        </p>
    </div>
    <p>
        When you publish to Facebook, Instagram or any other network, you must also follow that network's own terms, community
        guidelines and policies. Each network decides whether and how your content appears, and may change its features or APIs at any time.
    </p>

    <h2>3. Your account</h2>
    <ul>
        <li>You must give accurate information and keep your password and sign-in methods secure.</li>
        <li>You are responsible for everything that happens under your account and in your workspaces, including actions by members you invite.</li>
        <li>You must be at least 18 years old. If you use the service for an organisation, you confirm you are authorised to accept these Terms for it.</li>
        <li>Tell us right away at <a href="mailto:accounts@radhamadhavwebstore.com">accounts@radhamadhavwebstore.com</a> if you think your account has been misused.</li>
    </ul>

    <h2>4. Your content</h2>
    <ul>
        <li>You own the content you create, upload or publish. You give us permission to store, process and send it to the networks you choose, only to provide the service to you.</li>
        <li>You are responsible for your content and for having all the rights and permissions it needs (including music, images, trademarks and the people shown).</li>
        <li>You are responsible for the accounts you connect and confirm you are allowed to manage and publish to them.</li>
    </ul>

    <h2>5. Acceptable use</h2>
    <p>You agree not to use AiWazz Publish to:</p>
    <ul>
        <li>publish content that is illegal, hateful, harassing, violent, sexually exploitative, defamatory or that infringes anyone's rights;</li>
        <li>send spam, run fake engagement, impersonate others, or mislead people about who you are;</li>
        <li>break the terms or policies of Facebook, Instagram, YouTube or any other connected network;</li>
        <li>spread malware, or try to break, overload, probe or get unauthorised access to the service or other people's accounts;</li>
        <li>copy, resell or reverse-engineer the service except as the open-source licence allows.</li>
    </ul>
    <p>We may remove content, suspend or close accounts that break these rules, and report illegal activity to the authorities.</p>

    <h2>6. Open-source software</h2>
    <p>
        AiWazz Publish is built on the open-source project TryPost and is licensed under the GNU Affero General Public License v3.0.
        The source code of our version is available at
        <a href="https://github.com/Radhamadhavmeapi/trypost">github.com/Radhamadhavmeapi/trypost</a>. Your rights under that licence are not limited by these Terms.
    </p>

    <h2>7. Ending your use</h2>
    <p>
        You can stop using the service, disconnect accounts or delete your account at any time (see
        <a href="{{ route('aiwazz.legal.data-deletion') }}">Data Deletion</a>). We may suspend or end access if you break these Terms
        or if we need to for legal or security reasons.
    </p>

    <h2>8. No warranty</h2>
    <p>
        The service is provided <strong>"as is" and "as available"</strong>, without warranties of any kind, express or implied, including
        fitness for a particular purpose and non-infringement. We don't guarantee that the service will be uninterrupted or error-free, or that
        every post will be published at the exact time, since publishing depends on third-party networks and their APIs.
    </p>

    <h2>9. Limitation of liability</h2>
    <p>
        To the extent the law allows, RadhaMadhav WebStore LLP is not liable for any indirect, incidental, special, consequential or punitive
        damages, or for lost profits, revenue, data, reach or goodwill, arising from your use of the service. Our total liability for any claim
        relating to the service is limited to the amount you paid us for the service in the 12 months before the claim, or INR 1,000 if you paid nothing.
    </p>

    <h2>10. Changes to these Terms</h2>
    <p>We may update these Terms. We will change the "Last updated" date and, for important changes, tell you by email or in the app. Using the service after a change means you accept the new Terms.</p>

    <h2>11. Governing law</h2>
    <p>These Terms are governed by the laws of India. Any dispute will be subject to the exclusive jurisdiction of the courts in Thane, Maharashtra, India.</p>

    <h2>12. Contact</h2>
    <p>
        RadhaMadhav WebStore LLP<br>
        Email: <a href="mailto:accounts@radhamadhavwebstore.com">accounts@radhamadhavwebstore.com</a><br>
        WhatsApp: <a href="https://wa.me/919167696213">wa.me/919167696213</a>
    </p>
@endsection
