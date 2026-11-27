{{--
    Botones grandes para elegir una opción (cómodos en celular).
    Lo usan Carro/Moto y Empresa/Particular.
    Parámetros:
      $name      nombre del campo ('type', 'ownership')
      $legend    texto de la etiqueta
      $options   [valor => texto]
      $prefix    prefijo de ids
      $selected  valor marcado por defecto
      $icons     true → ícono de carro/moto junto al texto (solo para 'type')
--}}
@php($current = old($name, $selected))
<fieldset>
    <legend class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">{{ $legend }}</legend>
    <div class="grid grid-cols-2 gap-3">
        @foreach($options as $value => $text)
            <label for="{{ $prefix }}{{ $name }}_{{ $value }}" class="cursor-pointer">
                <input type="radio" name="{{ $name }}" value="{{ $value }}" id="{{ $prefix }}{{ $name }}_{{ $value }}"
                       class="peer sr-only" @checked($current === $value) required>
                <span class="flex items-center justify-center gap-2 py-4 rounded-2xl bg-gray-50 border-2 border-transparent text-sm font-black uppercase tracking-wider text-gray-500
                             peer-checked:border-reversso peer-checked:bg-orange-50 peer-checked:text-reversso peer-focus-visible:ring-2 peer-focus-visible:ring-reversso transition-all">
                    @if($icons ?? false)
                        @include('modules.logistics.vehicles._type-icon', ['type' => $value, 'class' => 'w-5 h-5'])
                    @endif
                    {{ $text }}
                </span>
            </label>
        @endforeach
    </div>
</fieldset>
