{{--
    "Your password" in a dialog that clears marks (App\Services\PasswordConfirm checks it). Hidden until there is
    something to clear; the browser is asked not to fill it in, so it is always typed.
    @param string $id  the input's id; its wrapper is {id}Wrap and its message {id}Error
--}}
<div id="{{ $id }}Wrap" class="mt-3" style="display:none;">
    <label class="small mb-1" for="{{ $id }}"><i class="fas fa-lock mr-1"></i> Enter <strong>your password</strong> to confirm</label>
    <input type="password" id="{{ $id }}" class="form-control form-control-sm" autocomplete="new-password" style="max-width:260px;" aria-describedby="{{ $id }}Error">
    <div class="text-danger small mt-1" id="{{ $id }}Error" role="alert"></div>
</div>
