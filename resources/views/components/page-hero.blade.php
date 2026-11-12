<section class="page-hero">
    <div class="container text-center"><span class="eyebrow">{{ $eyebrow ?? 'WELCOME TO CRAVEABLES' }}</span>
        <h1>{{ $heading ?? '' }}</h1>@if(!empty($subheading))<p>{{ $subheading }}</p>@endif
    </div>
</section>