{{--
    Casilla "Confirmo el kilometraje": solo aparece cuando el servidor avisó que
    el km inicial está muy por debajo del último del carro (error `odometer_jump`).
    Parámetros: $bag (error bag del modal), $prefix (prefijo de ids)
--}}
@if($errors->hasBag($bag) && $errors->getBag($bag)->has('odometer_jump'))
    <label for="{{ $prefix }}confirm_odometer"
           class="flex items-start gap-3 p-4 bg-amber-50 border border-amber-200 rounded-2xl cursor-pointer">
        <input type="checkbox" name="confirm_odometer" value="1" id="{{ $prefix }}confirm_odometer"
               class="mt-0.5 h-5 w-5 rounded-md border-amber-400 text-reversso focus:ring-reversso">
        <span class="text-xs font-bold text-amber-900">
            Confirmo el kilometraje: revisé el tablero y el número es correcto.
        </span>
    </label>
@endif
