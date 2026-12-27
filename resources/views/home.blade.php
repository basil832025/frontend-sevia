@extends('front.sevia::layouts.app')

@section('title', st('home.title', 'Sevia'))

@section('content')
    @include('front.sevia::home.sections.hero')
    @include('front.sevia::home.sections.summer-bestsellers')
    @include('front.sevia::home.sections.collections')
    @include('front.sevia::home.sections.discounts')
    @include('front.sevia::page-templates.home-discovery.template', ['content' => $discoveryContent])
    @include('front.sevia::page-templates.home-showroom.template', ['content' => $showroomContent])
    @include('front.sevia::home.sections.instagram')
@endsection
