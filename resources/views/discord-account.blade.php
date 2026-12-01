@if($scope === 'member')
    <x-member-layout title="Discord" :license="$license"><x-discord-link-form :scope="$scope" :configured="$configured" :linked="$linked"/></x-member-layout>
@else
    <x-layout title="Tautkan Discord" section="Pengaturan"><x-discord-link-form :scope="$scope" :configured="$configured" :linked="$linked"/></x-layout>
@endif
