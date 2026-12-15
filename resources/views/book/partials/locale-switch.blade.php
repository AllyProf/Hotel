@php $locales = config('hotel.locales', []); @endphp
@if(count($locales) > 1)
  <div class="language-option">
    <span>{{ strtoupper(app()->getLocale()) }} <i class="fa fa-angle-down"></i></span>
    <div class="flag-dropdown">
      <ul>
        @foreach($locales as $code => $label)
          <li>
            <form method="POST" action="{{ route('locale.update', $code) }}">
              @csrf
              <button type="submit" @if(app()->getLocale() === $code) aria-current="true" @endif>{{ $label }}</button>
            </form>
          </li>
        @endforeach
      </ul>
    </div>
  </div>
@endif
