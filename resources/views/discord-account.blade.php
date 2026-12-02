@if($scope === 'member')
    <x-member-layout title="Discord" :license="$license"><x-discord-link-form :scope="$scope" :configured="$configured" :linked="$linked"/></x-member-layout>
@else
    <x-layout title="Admin Account Link" section="Discord Operations">
        <x-discord-ops-heading title="Admin Account Link" description="Connect your administrator account to the Discord identity you use for staff commands." icon="link"/>
        <x-discord-link-form :scope="$scope" :configured="$configured" :linked="$linked"/>
    </x-layout>
@endif
