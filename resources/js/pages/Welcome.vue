<script setup lang="ts">
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { useReveal } from '@/composables/useReveal';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRight,
    Banknote,
    Bell,
    Bot,
    CalendarDays,
    Check,
    FileText,
    FlaskConical,
    Globe,
    LayoutGrid,
    Lock,
    Menu,
    Move,
    Package,
    RotateCw,
    Route as RouteIcon,
    Smartphone,
    Sparkles,
    Users,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps<{
    pricing?: {
        base_price: number;
        included_pools: number;
        price_per_pool: number;
        trial_days: number;
    };
    faq?: { q: string; a: string }[];
    canonical?: string;
    ogImage?: string;
}>();

const page = usePage();
const isAuthed = computed(() => !!(page.props.auth as { user?: unknown } | undefined)?.user);

// Pricing comes from config/billing.php via the controller; fall back to today's plan.
const pricing = computed(() => props.pricing ?? { base_price: 34.99, included_pools: 50, price_per_pool: 0.75, trial_days: 30 });
const dollars = computed(() => Math.floor(pricing.value.base_price));
const cents = computed(() => String(Math.round((pricing.value.base_price - dollars.value) * 100)).padStart(2, '0'));
const pricingPoints = computed(() => [
    `$${pricing.value.price_per_pool.toFixed(2)} / pool over ${pricing.value.included_pools}`,
    'Unlimited techs, each with their own login',
    `${pricing.value.trial_days}-day free trial`,
    'No credit card required',
]);
const faq = computed(() => props.faq ?? []);

// Plain path (route 'public.site' = /t/{slug}). NOT route() — Ziggy's route() is
// only a global inside <template> under SSR; calling it here throws in Node.
const demoUrl = '/t/demo';
const description =
    'All-in-one pool service management software that runs your whole business — route optimization, AI chemistry tracking, automated billing, a field app for technicians, and a branded customer website + portal. Built for pool cleaning businesses.';

// Header turns from transparent (over the hero) to a solid blurred bar on scroll.
const scrolled = ref(false);
const onScroll = () => (scrolled.value = window.scrollY > 60);
onMounted(() => {
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
});
onBeforeUnmount(() => window.removeEventListener('scroll', onScroll));

useReveal();

// Honest capability proof — true product facts, framed as outcomes. No invented metrics.
const proof = [
    { icon: Globe, label: 'Your own branded customer website + portal' },
    { icon: FlaskConical, label: 'AI chemistry from 12-visit trends + 7-day weather' },
    { icon: RouteIcon, label: 'Routes optimized in seconds' },
    { icon: Smartphone, label: 'A field app that works offline' },
];

// The workflow story: scheduling → service → invoicing.
const steps = [
    {
        icon: CalendarDays,
        title: 'Plan the day',
        desc: 'Optimized routes cut windshield time. Drag a stop to another tech and the whole pool moves with it — every future visit follows.',
    },
    {
        icon: Smartphone,
        title: 'Work the route',
        desc: 'Techs get an offline-ready field app with on-device chemistry dosing and photo capture — no signal required at the pool.',
    },
    {
        icon: Banknote,
        title: 'Get paid',
        desc: 'Photo + chemistry reports auto-email after every visit. Invoices and autopay run themselves, so the money follows the work.',
    },
];

// Signature differentiators get top billing (the review: don't weight every feature equally).
const signature = [
    {
        icon: Globe,
        title: 'Your own customer website + portal',
        desc: 'Most pool CRMs stop at the back office. RoutePilot also gives you a branded marketing site and a customer portal where homeowners see their pool health, service history, and next visit — fewer “when are you coming?” calls, and a premium experience that keeps clients.',
        cta: true,
    },
    {
        icon: FlaskConical,
        title: 'AI chemistry that thinks for your techs',
        desc: 'Never lose a chemical record or rewrite a service note. RoutePilot reads 12-visit trends and the 7-day weather forecast and tells the tech exactly what to add — on-device, even offline.',
    },
    {
        icon: RouteIcon,
        title: 'Smart routing + live operations',
        desc: 'Pack more stops into fewer miles, then watch the day unfold live — pending, in-progress, and completed stops in real time across every truck on one map.',
    },
];

// The rest of the platform — still benefit-first, in a compact grid.
const features = [
    { icon: Bell, title: 'Live route status', desc: 'See every truck in real time — per-stop badges and live map colors across all techs.' },
    {
        icon: Banknote,
        title: 'Automated billing & autopay',
        desc: 'Invoices, receipts, and card-on-file autopay run on their own — chase fewer payments.',
    },
    { icon: Package, title: 'Inventory management', desc: 'Stop guessing on chemical stock — usage auto-deducts from every service visit.' },
    {
        icon: FileText,
        title: 'Professional service reports',
        desc: 'Photo + chemistry reports emailed after every visit — you look buttoned-up automatically.',
    },
    {
        icon: LayoutGrid,
        title: 'Build-your-own dashboard',
        desc: 'Drag-to-reorder widgets for stops, map, weather, and billing — every user builds their view.',
    },
    {
        icon: Bot,
        title: 'AI assistant',
        desc: 'Ask about a customer, a route or a water test, or how to do anything — answers link straight to the right page.',
    },
    { icon: Move, title: 'Drag-to-reassign', desc: 'Move a stop to another tech in one drag and every future visit follows automatically.' },
    { icon: Users, title: 'Customer management', desc: 'A pool company CRM built in — pools, contacts, notes, and history in one place.' },
];

// What the live-preview site shows, and what every plan includes — data, not inline markup.
const demoFeatures = [
    'Browse services with photos, pricing, and FAQs',
    'Book a visit online — no phone tag',
    'An AI assistant that answers pool questions around the clock and passes new leads to you',
    'A customer login to track pool health, chemistry, and visit history',
    'Your branding end to end — logo, colors, and your own domain',
];
const included = [
    'Route optimization',
    'AI chemistry & dosing',
    'Scheduling & dispatch',
    'Customer website + portal',
    'Billing & autopay',
    'Offline field app',
    'Inventory tracking',
    'Service reports',
];
</script>

<template>
    <Head title="Pool Service Management Software">
        <meta name="description" :content="description" />
        <link v-if="canonical" rel="canonical" :href="canonical" />
        <!-- Open Graph -->
        <meta property="og:type" content="website" />
        <meta property="og:site_name" content="RoutePilot" />
        <meta property="og:title" content="RoutePilot — pool service software + your own customer website" />
        <meta property="og:description" :content="description" />
        <meta v-if="canonical" property="og:url" :content="canonical" />
        <meta v-if="ogImage" property="og:image" :content="ogImage" />
        <!-- Twitter -->
        <meta name="twitter:card" content="summary_large_image" />
        <meta name="twitter:title" content="RoutePilot — pool service software + your own customer website" />
        <meta name="twitter:description" :content="description" />
        <meta v-if="ogImage" name="twitter:image" :content="ogImage" />
    </Head>

    <div class="bg-background text-foreground flex min-h-svh flex-col">
        <!-- Header -->
        <header
            class="fixed inset-x-0 top-0 z-30 transition-all duration-300"
            :class="scrolled ? 'border-border bg-background/90 border-b shadow-sm backdrop-blur-md' : 'border-b border-transparent'"
        >
            <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6" aria-label="Primary">
                <Link href="/" class="flex items-center gap-2 text-2xl font-bold" aria-label="RoutePilot home">
                    <span class="flex size-8 items-center justify-center rounded-md bg-orange-500 text-white">
                        <RouteIcon class="size-5" />
                    </span>
                    <span> <span :class="scrolled ? 'text-sky-500' : 'text-sky-300'">Route</span><span class="text-orange-500">Pilot</span> </span>
                </Link>

                <div class="hidden items-center gap-7 text-sm font-medium sm:flex" :class="scrolled ? 'text-muted-foreground' : 'text-sky-100/90'">
                    <a href="#how" class="hover:text-foreground transition-colors">How it works</a>
                    <a href="#features" class="hover:text-foreground transition-colors">Features</a>
                    <a :href="demoUrl" target="_blank" class="hover:text-foreground transition-colors">Demo</a>
                    <a href="#pricing" class="hover:text-foreground transition-colors">Pricing</a>
                </div>

                <div class="flex items-center gap-3 sm:gap-5">
                    <!-- On a phone the section links (and Sign In) live in this menu. -->
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <button
                                type="button"
                                class="rounded-md p-2 sm:hidden"
                                :class="scrolled ? 'text-muted-foreground' : 'text-sky-100/90'"
                                aria-label="Menu"
                            >
                                <Menu class="size-5" />
                            </button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" class="w-44">
                            <DropdownMenuItem as-child><a href="#how">How it works</a></DropdownMenuItem>
                            <DropdownMenuItem as-child><a href="#features">Features</a></DropdownMenuItem>
                            <DropdownMenuItem as-child><a :href="demoUrl" target="_blank">Demo</a></DropdownMenuItem>
                            <DropdownMenuItem as-child><a href="#pricing">Pricing</a></DropdownMenuItem>
                            <DropdownMenuItem v-if="!isAuthed" as-child><Link :href="route('login')">Sign In</Link></DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                    <Link
                        v-if="isAuthed"
                        :href="route('dashboard')"
                        class="inline-flex items-center rounded-lg bg-orange-500 px-3 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-orange-600"
                    >
                        Dashboard
                    </Link>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="hidden text-sm font-medium transition-colors sm:inline"
                            :class="scrolled ? 'text-muted-foreground hover:text-foreground' : 'text-sky-100/90 hover:text-white'"
                        >
                            Sign In
                        </Link>
                        <Link
                            :href="route('register')"
                            class="inline-flex items-center rounded-lg bg-orange-500 px-3 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-orange-600"
                        >
                            Start Free Trial
                        </Link>
                    </template>
                </div>
            </nav>
        </header>

        <main class="flex-1">
            <!-- Hero -->
            <section
                class="relative flex min-h-svh items-center overflow-hidden px-4 pt-28 pb-24 sm:px-6"
                style="background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 40%, #0369a1 75%, #0ea5e9 100%)"
            >
                <div class="hero-dots pointer-events-none absolute inset-0"></div>
                <div class="pointer-events-none absolute inset-0 overflow-hidden">
                    <div
                        class="blob absolute rounded-full"
                        style="top: -10rem; right: -10rem; width: 32rem; height: 32rem; background: rgba(56, 189, 248, 0.08); filter: blur(48px)"
                    ></div>
                    <div
                        class="blob-2 absolute rounded-full"
                        style="bottom: -8rem; left: -8rem; width: 24rem; height: 24rem; background: rgba(96, 165, 250, 0.09); filter: blur(48px)"
                    ></div>
                    <div
                        class="blob-3 absolute rounded-full"
                        style="top: 33%; left: 50%; width: 18rem; height: 18rem; background: rgba(125, 211, 252, 0.06); filter: blur(48px)"
                    ></div>
                </div>

                <div
                    class="relative z-10 mx-auto grid w-full max-w-[96rem] items-center gap-10 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.35fr)] lg:gap-[2.4rem]"
                >
                    <!-- Left: copy -->
                    <div class="text-center lg:text-left">
                        <span
                            class="hero-animate hero-d1 mb-5 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-semibold text-sky-200"
                        >
                            <span class="size-1.5 rounded-full bg-orange-400"></span>
                            A Punchlist Labs Product
                        </span>
                        <h1 class="hero-animate hero-d2 leading-tight font-bold text-white" style="font-size: clamp(2.3rem, 5vw, 3.7rem)">
                            Run your whole pool business&nbsp;—<br />
                            <span class="bg-gradient-to-br from-orange-300 to-orange-500 bg-clip-text text-transparent">plus your own website.</span>
                        </h1>
                        <p class="hero-animate hero-d3 mx-auto mt-5 max-w-xl text-lg leading-relaxed text-sky-100/80 lg:mx-0">
                            Routing, chemistry, scheduling, and billing — and a branded customer website + portal your clients actually love. One
                            platform for pool service companies,
                            <strong class="font-semibold text-white">developed by an experienced pool service tech</strong>.
                        </p>
                        <div class="hero-animate hero-d4 mt-8 flex flex-col items-center gap-3 sm:flex-row sm:justify-center lg:justify-start">
                            <Link
                                :href="route('register')"
                                class="btn-glow inline-flex items-center gap-2 rounded-xl bg-orange-500 px-7 py-3.5 text-base font-bold text-white shadow-lg transition-colors hover:bg-orange-600"
                            >
                                Start Free Trial <ArrowRight class="size-5" />
                            </Link>
                            <a
                                :href="demoUrl"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex items-center gap-2 rounded-xl border-2 border-sky-200/30 px-7 py-3.5 text-base font-semibold text-white transition-colors hover:bg-white/10"
                            >
                                See the live demo <ArrowRight class="size-5" />
                            </a>
                        </div>
                        <p class="hero-animate hero-d5 mt-4 text-sm text-sky-300/60">
                            {{ pricing.trial_days }}-day free trial · No credit card required · Cancel anytime
                        </p>
                    </div>

                    <!-- Right: the product itself — the office dashboard (re-shoot it with ~/qa-scripts/routepilot-hero-shot.cjs).
                         Big on purpose: wider than its column, so on a narrower screen it runs off the right edge. -->
                    <div class="hero-animate hero-d3 hidden lg:block">
                        <img
                            src="/assets/images/screenshots/hero-dashboard.jpg"
                            alt="The RoutePilot dashboard: today's stops and customer requests beside the day's routes on a map and the weather"
                            width="1920"
                            height="1388"
                            class="hero-shot"
                        />
                    </div>
                </div>
            </section>

            <!-- Proof band: honest capability facts framed as outcomes -->
            <section class="border-border bg-muted/40 border-b">
                <div class="mx-auto grid max-w-6xl grid-cols-1 gap-x-6 gap-y-4 px-4 py-6 sm:grid-cols-2 sm:px-6 lg:grid-cols-4">
                    <div v-for="p in proof" :key="p.label" class="flex items-center gap-3">
                        <span class="bg-primary/10 text-primary flex size-9 shrink-0 items-center justify-center rounded-lg">
                            <component :is="p.icon" class="size-5" />
                        </span>
                        <span class="text-sm leading-snug font-medium">{{ p.label }}</span>
                    </div>
                </div>
            </section>

            <!-- Live preview: the demo site in a wide, real-screen browser frame (left),
                 with the pitch + what's inside on the right. -->
            <section class="bg-background py-20">
                <div class="mx-auto max-w-7xl px-4 sm:px-6">
                    <div class="grid items-center gap-10 lg:grid-cols-[1.7fr_1fr] lg:gap-14">
                        <!-- Left: the demo site in a wide, real-screen browser frame -->
                        <div class="reveal">
                            <a
                                :href="demoUrl"
                                target="_blank"
                                rel="noopener"
                                class="border-border block overflow-hidden rounded-xl border shadow-2xl ring-1 ring-black/5 transition-transform duration-300 hover:-translate-y-1"
                                aria-label="Open the live demo pool service website"
                            >
                                <div class="border-border bg-muted text-muted-foreground flex items-center gap-2 border-b px-3 py-2.5">
                                    <ArrowLeft class="size-3.5" />
                                    <ArrowRight class="size-3.5 opacity-40" />
                                    <RotateCw class="size-3.5" />
                                    <span class="bg-background ml-1 flex flex-1 items-center gap-1.5 truncate rounded-full px-3 py-1 text-xs">
                                        <Lock class="size-3 text-emerald-500" /> routepilot.pro/t/demo
                                    </span>
                                </div>
                                <div class="relative aspect-[16/10] overflow-hidden bg-white dark:bg-slate-900">
                                    <img
                                        src="/assets/images/screenshots/demo-landing.jpg"
                                        alt="A live pool service company website built and hosted on RoutePilot"
                                        class="size-full object-cover object-top dark:hidden"
                                        loading="lazy"
                                    />
                                    <img
                                        src="/assets/images/screenshots/dark/demo-landing.jpg"
                                        alt="A live pool service company website built and hosted on RoutePilot"
                                        class="hidden size-full object-cover object-top dark:block"
                                        loading="lazy"
                                    />
                                </div>
                            </a>
                        </div>

                        <!-- Right: the pitch + what's inside the demo -->
                        <div class="reveal" style="transition-delay: 0.1s">
                            <p class="text-primary mb-3 text-sm font-semibold tracking-widest uppercase">Live preview</p>
                            <h2 class="text-2xl font-bold sm:text-3xl">See a RoutePilot website in action</h2>
                            <p class="text-muted-foreground mt-4 leading-relaxed">
                                Every RoutePilot account includes a branded website for your company — not a template you wrestle with, but a
                                complete, ready-to-go site that's live the day you sign up. This one belongs to our demo company: explore it to see
                                what your customers would find. Their private portal sits behind its Customer login.
                            </p>
                            <ul class="mt-6 space-y-3 text-sm">
                                <li v-for="item in demoFeatures" :key="item" class="flex items-start gap-3">
                                    <Check class="text-primary mt-0.5 size-5 shrink-0" />
                                    <span>{{ item }}</span>
                                </li>
                            </ul>
                            <a
                                :href="demoUrl"
                                target="_blank"
                                rel="noopener"
                                class="bg-primary text-primary-foreground hover:bg-primary/90 mt-8 inline-flex items-center gap-2 rounded-xl px-6 py-3 text-sm font-bold shadow-md transition-colors"
                            >
                                Open the live demo <ArrowRight class="size-4" />
                            </a>
                        </div>
                    </div>
                </div>
            </section>

            <!-- How it works: the scheduling → service → invoicing story -->
            <section id="how" class="border-border bg-muted/30 border-y py-20">
                <div class="mx-auto max-w-6xl px-4 sm:px-6">
                    <div class="reveal mx-auto mb-14 max-w-2xl text-center">
                        <h2 class="text-2xl font-bold sm:text-3xl">From schedule to invoice,<br />without the busywork</h2>
                        <p class="text-muted-foreground mt-3">
                            Pool route software that carries a job from planning to payment — so your team spends less time on admin and more time on
                            pools.
                        </p>
                    </div>
                    <div class="grid gap-8 md:grid-cols-3">
                        <div
                            v-for="(s, i) in steps"
                            :key="s.title"
                            class="reveal border-border bg-card/40 relative rounded-2xl border p-6"
                            :style="{ transitionDelay: `${i * 0.1}s` }"
                        >
                            <span class="text-muted-foreground/15 absolute top-5 right-5 text-4xl font-bold">{{ i + 1 }}</span>
                            <div class="mb-2 flex items-center gap-3">
                                <span class="bg-primary/10 text-primary flex size-12 shrink-0 items-center justify-center rounded-xl">
                                    <component :is="s.icon" class="size-6" />
                                </span>
                                <h3 class="text-lg font-bold">{{ s.title }}</h3>
                            </div>
                            <p class="text-muted-foreground text-sm leading-relaxed">{{ s.desc }}</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Signature features: the differentiators, weighted heavier than the rest -->
            <section class="bg-background py-20">
                <div class="mx-auto max-w-6xl px-4 sm:px-6">
                    <h2 class="reveal mx-auto mb-4 max-w-2xl text-center text-2xl font-bold sm:text-3xl">
                        The all-in-one pool service app — and the only one that hands you a website
                    </h2>
                    <p class="reveal text-muted-foreground mx-auto mb-12 max-w-2xl text-center">
                        Matching feature checklists isn't enough. These are the things RoutePilot does that make owners switch.
                    </p>
                    <div class="grid gap-6 lg:grid-cols-3">
                        <div
                            v-for="(s, i) in signature"
                            :key="s.title"
                            class="reveal border-border bg-background flex flex-col rounded-2xl border p-7 shadow-sm"
                            :class="i === 0 ? 'lg:ring-primary/20 lg:row-span-1 lg:ring-1' : ''"
                            :style="{ transitionDelay: `${i * 0.08}s` }"
                        >
                            <div class="mb-3 flex items-center gap-3">
                                <span class="bg-primary/10 text-primary flex size-12 shrink-0 items-center justify-center rounded-xl">
                                    <component :is="s.icon" class="size-6" />
                                </span>
                                <h3 class="text-lg font-bold">{{ s.title }}</h3>
                            </div>
                            <p class="text-muted-foreground flex-1 text-sm leading-relaxed">{{ s.desc }}</p>
                            <a
                                v-if="s.cta"
                                :href="demoUrl"
                                target="_blank"
                                rel="noopener"
                                class="text-primary mt-4 inline-flex items-center gap-1 text-sm font-semibold hover:underline"
                            >
                                See a real site built on RoutePilot <ArrowRight class="size-4" />
                            </a>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Everything else -->
            <section id="features" class="border-border bg-muted/30 border-y py-20">
                <div class="mx-auto max-w-6xl px-4 sm:px-6">
                    <h2 class="reveal mx-auto mb-3 max-w-2xl text-center text-2xl font-bold sm:text-3xl">
                        Everything a pool service business needs, in one place
                    </h2>
                    <p class="reveal text-muted-foreground mx-auto mb-12 max-w-2xl text-center">
                        A pool company CRM, billing, inventory, and pool technician software — no more stitching together five disconnected tools.
                    </p>
                    <div class="grid grid-cols-1 gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-4">
                        <div v-for="(f, i) in features" :key="f.title" class="reveal" :style="{ transitionDelay: `${(i % 4) * 0.08}s` }">
                            <div class="mb-2 flex items-center gap-3">
                                <div class="bg-primary/10 text-primary flex size-12 shrink-0 items-center justify-center rounded-xl">
                                    <component :is="f.icon" class="size-6" />
                                </div>
                                <h3 class="font-bold">{{ f.title }}</h3>
                            </div>
                            <p class="text-muted-foreground text-sm leading-relaxed">{{ f.desc }}</p>
                        </div>
                    </div>
                </div>
            </section>

            <!--
                Testimonial slot — drop in a REAL quote when available (e.g. a happy customer);
                do not fabricate. Ready-to-use markup:
                <section class="bg-background py-20">
                    <figure class="reveal mx-auto max-w-3xl px-4 text-center sm:px-6">
                        <blockquote class="text-xl font-medium leading-relaxed sm:text-2xl">“REAL QUOTE HERE.”</blockquote>
                        <figcaption class="mt-5 text-sm text-muted-foreground">Name · Company</figcaption>
                    </figure>
                </section>
            -->

            <!-- Pricing -->
            <section id="pricing" class="bg-background py-20">
                <div class="mx-auto max-w-5xl px-4 sm:px-6">
                    <div class="reveal mx-auto mb-10 max-w-2xl text-center">
                        <h2 class="text-2xl font-bold sm:text-3xl">Simple, transparent pricing</h2>
                        <p class="text-muted-foreground mt-3">One plan. Everything included. You only pay more as you grow.</p>
                    </div>

                    <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)]">
                        <!-- Plan card -->
                        <div class="reveal border-border bg-muted/30 rounded-2xl border p-8 text-center shadow-xl">
                            <p class="font-bold">
                                <span class="text-5xl">${{ dollars }}</span
                                ><span class="text-2xl">.{{ cents }}</span
                                ><span class="text-muted-foreground text-base font-medium">/mo</span>
                            </p>
                            <p class="text-muted-foreground mt-2">Includes {{ pricing.included_pools }} pools and unlimited techs</p>
                            <ul class="mx-auto mt-6 max-w-xs space-y-2.5 text-left text-sm">
                                <li v-for="p in pricingPoints" :key="p" class="flex items-center gap-2">
                                    <Check class="size-5 shrink-0 text-green-500" />
                                    <span>{{ p }}</span>
                                </li>
                            </ul>
                            <Link
                                :href="route('register')"
                                class="mt-7 inline-flex w-full items-center justify-center rounded-xl bg-orange-500 px-6 py-3.5 font-bold text-white shadow transition-colors hover:bg-orange-600"
                            >
                                Get Started
                            </Link>
                            <p class="text-muted-foreground mt-3 text-xs">No credit card required · Cancel anytime</p>
                        </div>

                        <!-- What's included + FAQ -->
                        <div class="reveal" style="transition-delay: 0.12s">
                            <h3 class="mb-3 flex items-center gap-2 font-bold"><Sparkles class="text-primary size-4" /> What's included</h3>
                            <ul class="mb-8 grid grid-cols-1 gap-2 text-sm sm:grid-cols-2">
                                <li v-for="inc in included" :key="inc" class="flex items-center gap-2">
                                    <Check class="size-4 shrink-0 text-green-500" /> <span>{{ inc }}</span>
                                </li>
                            </ul>

                            <h3 class="mb-3 font-bold">Pricing questions</h3>
                            <dl class="space-y-4">
                                <div v-for="f in faq" :key="f.q">
                                    <dt class="text-sm font-semibold">{{ f.q }}</dt>
                                    <dd class="text-muted-foreground mt-1 text-sm leading-relaxed">{{ f.a }}</dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <!-- Footer -->
        <footer class="border-border bg-muted/40 border-t">
            <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6">
                <div class="grid gap-8 md:grid-cols-4">
                    <div class="md:col-span-2">
                        <span class="flex items-center gap-2 text-lg font-bold">
                            <span class="flex size-7 items-center justify-center rounded-md bg-orange-500 text-white"
                                ><RouteIcon class="size-4"
                            /></span>
                            <span><span class="text-sky-500 dark:text-sky-300">Route</span><span class="text-orange-500">Pilot</span></span>
                        </span>
                        <p class="text-muted-foreground mt-3 max-w-xs text-sm leading-relaxed">
                            The all-in-one pool service management platform — software for pool cleaning businesses that want to run leaner and look
                            more professional. Built by Punchlist Labs.
                        </p>
                    </div>
                    <div>
                        <h3 class="text-foreground mb-3 text-sm font-semibold">Product</h3>
                        <ul class="space-y-2 text-sm">
                            <li><a href="#how" class="text-muted-foreground hover:text-foreground transition-colors">How it works</a></li>
                            <li><a href="#features" class="text-muted-foreground hover:text-foreground transition-colors">Features</a></li>
                            <li><a href="#pricing" class="text-muted-foreground hover:text-foreground transition-colors">Pricing</a></li>
                            <li>
                                <Link :href="route('register')" class="text-muted-foreground hover:text-foreground transition-colors"
                                    >Start Free Trial</Link
                                >
                            </li>
                        </ul>
                    </div>
                    <div>
                        <h3 class="text-foreground mb-3 text-sm font-semibold">Account</h3>
                        <ul class="space-y-2 text-sm">
                            <li><Link :href="route('login')" class="text-muted-foreground hover:text-foreground transition-colors">Sign In</Link></li>
                            <li>
                                <Link :href="route('register')" class="text-muted-foreground hover:text-foreground transition-colors"
                                    >Create account</Link
                                >
                            </li>
                            <li>
                                <a :href="demoUrl" target="_blank" class="text-muted-foreground hover:text-foreground transition-colors">Live demo</a>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="border-border mt-8 flex flex-col items-center gap-3 border-t pt-6 sm:flex-row sm:justify-between">
                    <p class="text-muted-foreground text-sm">© {{ new Date().getFullYear() }} RoutePilot. All rights reserved.</p>
                    <div class="text-muted-foreground flex items-center gap-4 text-sm">
                        <Link href="/privacy" class="hover:text-foreground transition-colors">Privacy</Link>
                        <Link href="/terms" class="hover:text-foreground transition-colors">Terms</Link>
                    </div>
                </div>
            </div>
        </footer>
    </div>
</template>
