<x-landing-layout :title="__('Terms of Service — KazuhaDev')">
  <a class="skip-link" href="#terms-content">{{ __('Skip to content') }}</a>

  <header class="header" data-header>
    <div class="container header__inner">
      <a href="{{ route('home') }}" class="brand" aria-label="{{ __('KazuhaDev — back to home') }}">
        <img class="brand__img" src="{{ $logoUrl }}" alt="" width="110" height="32">
        <span class="brand__word">KazuhaDev</span>
      </a>
    </div>
  </header>

  <main id="main">
    <section class="terms" id="terms-content" aria-labelledby="terms-title">
      <div class="container">
        <div class="terms__inner">
          <p class="terms__eyebrow">{{ __('Legal') }}</p>
          <h1 class="terms__title" id="terms-title">Terms of Service</h1>
          <p class="terms__updated">{{ __('Last updated') }}: {{ now()->format('F j, Y') }}</p>

          <div class="terms__body">
            <h2>{{ __('Product and Service Scope') }}</h2>
            <p>{{ __('KazuhaDev provides game access and enhancement packages for the game Rules of Survival. Packages are delivered as license keys that grant access to the selected service features.') }}</p>

            <h2>{{ __('License Activation and Access Duration') }}</h2>
            <p>{{ __('A license becomes active when the key is first used on a device. The access duration follows the package you purchased and is measured from the moment of first activation.') }}</p>

            <h2>{{ __('Device Restrictions') }}</h2>
            <p>{{ __('Licenses are tied to the device on which they are activated. The license applies to that device, and the service is not transferred between devices automatically.') }}</p>

            <h2>{{ __('Orders and Payments') }}</h2>
            <p>{{ __('Orders are placed through the site checkout, where you select a package and complete the payment through the available payment methods. You are responsible for providing correct contact and license details at the time of purchase.') }}</p>

            <h2>{{ __('Support') }}</h2>
            <p>{{ __('All communication — including purchases, activation, hardware-ID resets, and renewals — is handled via admin WhatsApp, with a link available in the footer of the site.') }}</p>

            <h2>{{ __('Questions') }}</h2>
            <p>{{ __('If you have any questions about these terms or your purchase, contact us through the support channel listed above.') }}</p>
          </div>
        </div>
      </div>
    </section>
  </main>

  <x-landing-footer :whatsapp="$whatsapp" :logoUrl="$logoUrl" />
</x-landing-layout>
