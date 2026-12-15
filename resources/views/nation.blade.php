@extends('layouts.app')

@section('title', $n['name'].' — '.$n['eyebrow'])
@section('description', 'Plan a trip to '.$n['name'].' with Teyvat Travel Services: itineraries, traveller\'s notes and a photo gallery for the '.$n['name'].' chapter of your journey.')
@section('body-class', 'chapter-'.$slug)

@section('content')
    @include('partials.nation', ['n' => $n, 'slug' => $slug])
@endsection
