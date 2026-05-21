<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="dark">
        <meta name="theme-color" content="#0a0e1a">
        <meta name="description" content="A 4-team Premier League season simulator with live standings and Monte Carlo championship odds.">

        <title>Premier League Simulator · Futbol Ligi</title>

        <link rel="icon" type="image/svg+xml" href="/favicon.svg">

        @vite(['resources/js/main.js'])

        <style>
            html, body { margin: 0; background-color: #0a0e1a; }
        </style>
    </head>
    <body>
        <div id="app"></div>
    </body>
</html>
