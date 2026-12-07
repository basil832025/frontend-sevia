@extends('front.sevia::layouts.app')

@section('title', $title . ' | Sevia')
@section('meta_description', $description)

@section('content')
    <article class="mx-auto max-w-3xl space-y-6 px-5 py-12 text-base leading-7 text-[#5B2730]">
        <h1 class="font-cormorant text-4xl font-medium leading-tight">{{ $title }}</h1>

        <div class="legal-article">
            {!! $article !!}
        </div>
    </article>
    <style>
        .legal-article h2 {
            margin: 1.5rem 0 .5rem;
            font-size: 1.25rem;
            font-weight: 600;
        }

        .legal-article p + p {
            margin-top: .5rem;
        }

        .legal-article a {
            text-decoration: underline;
        }
    </style>
@endsection
