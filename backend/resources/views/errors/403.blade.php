@extends('errors.layout')

@section('code', '403')
@section('title', 'Accès non autorisé')
@section('message', ($exception?->getMessage() ?: 'Vous n’avez pas les autorisations nécessaires pour accéder à cette page.'))

