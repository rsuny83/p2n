<x-public-layout title="Contact Us" description="Ask a question, report a concern or talk to us about a mosque partnership.">
    <x-page-hero title="Talk to us" icon="envelope">Questions, concerns and mosque partnerships are all welcome.</x-page-hero>
    <div class="mx-auto grid max-w-6xl gap-14 px-5 py-20 lg:grid-cols-[1fr_1.5fr] lg:py-28">
        <div>
            <h2 class="section-title text-primary">A person will read this</h2>
            <p class="mt-5 text-lg leading-relaxed">Choose the topic that fits best, so your message reaches the right place.</p>
            <ul class="mt-8 grid gap-6">
                @foreach ([
                    ['shield-exclamation', 'Reporting someone?', 'Tell us who and what happened. Please do not include passwords or bank details.'],
                    ['building-library', 'From a mosque?', 'Include the name of the mosque and its city.'],
                ] as [$icon, $heading, $text])
                    <li class="flex gap-4">
                        <x-dynamic-component :component="'heroicon-o-'.$icon" class="size-7 shrink-0 text-accent-dark" />
                        <div><h3 class="text-xl font-semibold text-primary">{{ $heading }}</h3><p class="mt-1">{{ $text }}</p></div>
                    </li>
                @endforeach
            </ul>
        </div>
        <form method="POST" action="{{ route('contact.store') }}" class="grid gap-6 self-start rounded-card border border-line bg-panel p-6 shadow-xl shadow-primary-deep/5 sm:grid-cols-2 sm:p-10">
            @csrf
            @if (session('status'))
                <p role="status" class="rounded-control bg-primary p-4 text-surface sm:col-span-2">{{ session('status') }}</p>
            @endif
            <x-field name="topic" label="What is it about?" icon="tag" class="sm:col-span-2">
                <select id="topic" name="topic" data-select class="control-input">
                    @foreach (App\Http\Requests\ContactRequest::Topics as $value => $label)
                        <option value="{{ $value }}" @selected(old('topic', request()->query('topic')) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field name="name" label="Your name" icon="user" :value="old('name')" placeholder="For example, Aisha Khan" autocomplete="name" required />
            <x-field name="email" label="Email address" icon="envelope" type="email" :value="old('email')" placeholder="you@example.com" autocomplete="email" required />
            <x-field name="message" label="Message" icon="chat-bubble-bottom-center-text" class="sm:col-span-2">
                <textarea id="message" name="message" rows="6" required placeholder="Write your message here. A few details help us to answer faster." @error('message') aria-invalid="true" aria-describedby="message-error" @enderror class="control-input">{{ old('message') }}</textarea>
            </x-field>
            <button class="lift btn-primary justify-self-start"><x-heroicon-o-paper-airplane class="size-5" /> Send message</button>
        </form>
    </div>
</x-public-layout>
