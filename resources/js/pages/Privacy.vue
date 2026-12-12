<script setup lang="ts">
import LegalSection from '@/components/legal/LegalSection.vue';
import LegalShell from '@/components/legal/LegalShell.vue';
import { Head } from '@inertiajs/vue3';

const toc = [
    { id: 'overview', label: 'Overview' },
    { id: 'data-collected', label: 'Information We Collect' },
    { id: 'how-we-use', label: 'How We Use It' },
    { id: 'sharing', label: 'How We Share It' },
    { id: 'cookies', label: 'Cookies & Tracking' },
    { id: 'security', label: 'Data Security' },
    { id: 'retention', label: 'Data Retention' },
    { id: 'your-rights', label: 'Your Rights' },
    { id: 'third-parties', label: 'Third-Party Services' },
    { id: 'children', label: "Children's Privacy" },
    { id: 'changes', label: 'Policy Changes' },
    { id: 'contact', label: 'Contact Us' },
];
</script>

<template>
    <Head title="Privacy Policy" />
    <LegalShell
        title="Privacy Policy"
        subtitle="We respect your privacy and are committed to protecting your personal data."
        updated="Last updated: December 12, 2026 · Effective: October 19, 2026"
        :toc="toc"
    >
        <div class="border-primary/25 bg-primary/10 text-foreground rounded-xl border p-4 text-sm">
            This Privacy Policy describes how <strong>Punchlist Labs</strong> ("we," "our," or "us") collects, uses, and shares information when you
            use the <strong>RoutePilot</strong> platform and related services (collectively, the "Service"). By accessing or using the Service, you
            agree to the practices described in this policy.
        </div>

        <LegalSection :n="1" id="overview" title="Overview">
            <p>
                RoutePilot is a software-as-a-service (SaaS) platform that enables pool and spa service companies ("Subscribers") to manage their
                operations, including route planning, chemical tracking, customer management, and technician coordination.
            </p>
            <p>
                If you are a homeowner accessing a pool service company's customer portal built on RoutePilot, your data is handled by that service
                company under their own privacy policy. We process it on their behalf as a data processor.
            </p>
            <p>
                We do not sell your personal information to third parties. We are not in the business of advertising — we are in the business of
                building great software.
            </p>
        </LegalSection>

        <LegalSection :n="2" id="data-collected" title="Information We Collect">
            <p>
                <strong>Account Information.</strong> When you register, we collect your name, email address, password (stored as a secure hash), and
                company name. We use this to create and manage your account.
            </p>
            <p>
                <strong>Business Data.</strong> This includes customer records, pool information, chemical readings, service visit reports, photos,
                route schedules, inventory, and billing records that you create through the platform. This data is yours.
            </p>
            <p>
                <strong>Location Data.</strong> We collect addresses and map coordinates for service locations to enable route optimization and map
                features, and we use your business address to fetch local weather forecasts. While a technician uses the field app with location
                turned on, we record their phone's last known position (shown to their company's office, and deleted after 7 days) and where each
                visit was completed (kept on the visit report).
            </p>
            <p>
                <strong>Usage Data.</strong> We collect standard server logs including IP address, browser type, pages visited, and timestamps. This
                helps us diagnose issues and improve performance.
            </p>
            <p>
                <strong>AI Conversations.</strong> When you use the AI Assistant, your messages and the AI's responses are stored in your account to
                maintain conversation history. We do not use your conversations to train AI models.
            </p>
            <p>
                <strong>Customer Portal Data.</strong> When homeowners access your customer portal, submit contact forms, or request services, that
                data is stored in your account's database. You are the data controller for this information. For a contact form or chat on a company's
                website we also record the sender's IP address, to limit abuse; it is cleared after 90 days.
            </p>
            <p>
                <strong>Communications.</strong> If you contact us via email or support channels, we retain those communications to assist you and
                improve our service.
            </p>
        </LegalSection>

        <LegalSection :n="3" id="how-we-use" title="How We Use Your Information">
            <p>We use your information to:</p>
            <ul>
                <li>Provide, maintain, and improve the RoutePilot platform</li>
                <li>Optimize service routes</li>
                <li>Perform water chemistry analysis and generate treatment recommendations</li>
                <li>Send service notifications, invoices, and system emails on your behalf</li>
                <li>Fetch weather data relevant to your service locations</li>
                <li>Power the AI Assistant with your business context</li>
                <li>Generate your public-facing landing page and customer portal</li>
                <li>Detect and prevent fraud, abuse, and security threats</li>
                <li>Communicate with you about your account and platform updates</li>
            </ul>
            <p>We do not use your business data for advertising, profiling, or any purpose unrelated to delivering the Service.</p>
        </LegalSection>

        <LegalSection :n="4" id="sharing" title="How We Share Your Information">
            <p><strong>We do not sell your data.</strong> We share information only in these limited circumstances:</p>
            <ul>
                <li>
                    <strong>AI Providers:</strong> Messages to the AI Assistant, with the business details needed to answer them, are sent to OpenAI
                    or Anthropic (Claude) for processing. RoutePilot chooses the provider and uses its own account with them. Under their API terms,
                    these providers do not use this data to train their models.
                </li>
                <li>
                    <strong>Weather Services:</strong> The map coordinates of your business address are sent to Open-Meteo (a free, open-source
                    weather API) to fetch forecasts. No personally identifiable information is transmitted.
                </li>
                <li>
                    <strong>Map Services:</strong> Maps are drawn with Google Maps. When a page shows a map, your browser loads it from Google, and
                    the locations shown on it are sent to Google for map rendering.
                </li>
                <li>
                    <strong>Geocoding:</strong> Service addresses, your business address and the ZIP code for a website's service-area map are sent to
                    Google (the Google Maps Geocoding API) to find their map coordinates. Only the address is sent, not the name of the person it
                    belongs to.
                </li>
                <li>
                    <strong>Payments:</strong> Card payments are handled by Stripe. Card details are entered on Stripe's pages and go to Stripe; we
                    never see or store the full card number. We keep only a card's brand, last four digits and expiry date, so you can recognise it.
                </li>
                <li>
                    <strong>Phone and Desktop Notifications:</strong> If you turn on notifications on a device, each one is delivered through that
                    browser's push service (run by Google, Mozilla or Apple).
                </li>
                <li>
                    <strong>Email Delivery:</strong> We use your configured SMTP provider (or our platform default) to send emails on your behalf.
                </li>
                <li>
                    <strong>Legal Compliance:</strong> We may disclose information if required by law, court order, or to protect the rights, safety,
                    or property of our users or the public.
                </li>
            </ul>
            <p>We do not share your data with advertisers, data brokers, or any third party for their own marketing purposes.</p>
        </LegalSection>

        <LegalSection :n="5" id="cookies" title="Cookies &amp; Tracking">
            <p>
                We use essential cookies for authentication and session management. We use localStorage for theme preferences (dark/light mode) and UI
                state. We do not use third-party analytics, advertising cookies, or tracking pixels.
            </p>
            <p>Pages that show a map load Google Maps, and Google may set its own cookies subject to Google's privacy policy.</p>
        </LegalSection>

        <LegalSection :n="6" id="security" title="Data Security">
            <p>We implement industry-standard security measures including:</p>
            <ul>
                <li>All data transmitted over HTTPS (TLS encryption)</li>
                <li>Passwords stored using bcrypt hashing (never stored in plain text)</li>
                <li>Database-backed sessions with configurable lifetime</li>
                <li>CSRF protection on all state-changing requests</li>
                <li>Role-based access control (company admin, technician, customer)</li>
                <li>Tenant data isolation — each company's data is logically separated</li>
                <li>API keys and sensitive settings encrypted at rest</li>
            </ul>
            <p>
                No system is 100% secure. If you discover a vulnerability, please contact us at
                <a href="mailto:security@punchlistlabs.com">security@punchlistlabs.com</a>.
            </p>
        </LegalSection>

        <LegalSection :n="7" id="retention" title="Data Retention">
            <p>
                We keep your data for as long as your account is open. If you cancel, we keep it until you ask us to delete it, so nothing is lost if
                you come back.
            </p>
            <p>
                Your data is deleted on request: ask at any time at <a href="mailto:privacy@punchlistlabs.com">privacy@punchlistlabs.com</a>. Where
                business records such as invoices and payments must be kept, we remove the personal details from them instead, so they no longer
                identify anyone.
            </p>
            <p>Some things are removed automatically:</p>
            <ul>
                <li>Conversations with the AI Assistant: 45 days after the last message in them</li>
                <li>Notifications you have read: after 90 days</li>
                <li>A technician's last known position: after 7 days</li>
                <li>The IP address recorded with a website contact form or chat: after 90 days</li>
                <li>Files attached to emails you send to customers: 90 days after sending</li>
            </ul>
        </LegalSection>

        <LegalSection :n="8" id="your-rights" title="Your Rights">
            <p>Depending on your jurisdiction, you may have the right to:</p>
            <ul>
                <li>Access the personal data we hold about you</li>
                <li>Request correction of inaccurate data</li>
                <li>Request deletion of your data</li>
                <li>Export your data in a portable format</li>
                <li>Object to or restrict certain processing</li>
                <li>Withdraw consent where processing is based on consent</li>
            </ul>
            <p>To exercise these rights, contact us at <a href="mailto:privacy@punchlistlabs.com">privacy@punchlistlabs.com</a>.</p>
        </LegalSection>

        <LegalSection :n="9" id="third-parties" title="Third-Party Services">
            <p>RoutePilot integrates with the following third-party services. Each has its own privacy policy:</p>
            <ul>
                <li><strong>OpenAI</strong> and <strong>Anthropic (Claude)</strong> — AI Assistant conversations (RoutePilot chooses which)</li>
                <li><strong>Open-Meteo</strong> — Weather forecast data (free, open-source, no API key)</li>
                <li><strong>Google Maps</strong> — Map rendering and turning addresses into map coordinates (geocoding)</li>
                <li><strong>Stripe</strong> — Card payments and subscriptions</li>
                <li><strong>Browser push services (Google, Mozilla, Apple)</strong> — Notifications, if you turn them on</li>
                <li><strong>Google OAuth</strong> — Optional social login</li>
            </ul>
            <p>
                Payments are processed by Stripe: your RoutePilot subscription through our Stripe account, and card payments from your customers
                through the Stripe account you connect. RoutePilot never stores full card numbers.
            </p>
        </LegalSection>

        <LegalSection :n="10" id="children" title="Children's Privacy">
            <p>
                RoutePilot is designed for business use by pool service professionals. We do not knowingly collect personal information from children
                under 13. If you believe a child has provided us with personal data, please contact us and we will promptly delete it.
            </p>
        </LegalSection>

        <LegalSection :n="11" id="changes" title="Policy Changes">
            <p>
                We may update this Privacy Policy from time to time. When we make material changes, we will notify you by email or through a prominent
                notice on the platform. Your continued use of the Service after changes take effect constitutes acceptance of the updated policy.
            </p>
        </LegalSection>

        <LegalSection :n="12" id="contact" title="Contact Us">
            <p>If you have questions about this Privacy Policy or our data practices, contact us at:</p>
            <p>
                <strong>Punchlist Labs</strong><br />
                Email: <a href="mailto:privacy@punchlistlabs.com">privacy@punchlistlabs.com</a><br />
                Web: <a href="https://punchlistlabs.com" target="_blank" rel="noopener">punchlistlabs.com</a>
            </p>
        </LegalSection>
    </LegalShell>
</template>
