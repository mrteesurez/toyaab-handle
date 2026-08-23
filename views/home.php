<section class="hero">
    <p class="eyebrow">Toyaab Handle</p>
    <h1>Claim your Toyaab Handle.<br>Build your digital identity.</h1>
    <p class="lead">
        One short link for who you are: your name, bio, website, social profiles
        and custom links - all on a clean public page at
        <code><?= e(th_config('app.handle_url')) ?>/@username</code>.
    </p>

    <form class="claim-form" action="/register" method="get" novalidate>
        <span class="claim-prefix">handle.toyaab.com/@</span>
        <input type="text" name="username" id="claim-username" placeholder="yourname"
               data-handle-check="1" data-handle-hint="claim-hint"
               pattern="[A-Za-z][A-Za-z0-9_]{2,29}" autocomplete="off" spellcheck="false">
        <button class="btn btn-primary" type="submit">Check availability</button>
    </form>
    <p class="claim-hint handle-status" id="claim-hint">3-30 characters, letters, numbers and underscores.</p>
</section>

<section class="cards">
    <article class="card">
        <h2>Your handle, everywhere</h2>
        <p>A single memorable <code>@username</code> that identifies you across Toyaab services.</p>
    </article>
    <article class="card">
        <h2>A profile that looks sharp</h2>
        <p>Photo, name, bio, location, profession, website and links on a fast public page.</p>
    </article>
    <article class="card">
        <h2>Built for trust</h2>
        <p>Secure accounts today, verification badges and richer identity signals later.</p>
    </article>
</section>
