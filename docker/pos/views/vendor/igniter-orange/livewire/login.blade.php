<div>
    <h1 class="card-title h4 mb-4 font-weight-normal">
        @lang('igniter.orange::default.text_login')
    </h1>
    <x-igniter-orange::forms.form id="login-form" wire:submit="onLogin">
        <div class="form-group">
            <div class="input-group">
                <input
                    type="text"
                    class="form-control input-lg"
                    wire:model="form.username"
                    placeholder="@lang('pos.username')"
                    autocomplete="username"
                    required
                />
                <span class="input-group-text"><i class="fa fa-user"></i></span>
            </div>
            <x-igniter-orange::forms.error field="form.username" class="text-danger"/>
        </div>

        <div class="form-group">
            <div class="input-group">
                <input
                    type="password"
                    wire:model="form.password"
                    class="form-control input-lg"
                    placeholder="@lang('igniter.user::default.login.label_password')"
                    autocomplete="current-password"
                    required
                />
                <span class="input-group-text"><i class="fa fa-lock"></i></span>
            </div>
            <x-igniter-orange::forms.error field="form.password" class="text-danger"/>
        </div>

        <div class="form-group">
            <div class="form-check">
                <input
                    id="rememberLogin"
                    class="form-check-input"
                    type="checkbox"
                    wire:model="form.remember"
                    name="remember"
                    value="1"
                />
                <label class="form-check-label" for="rememberLogin">
                    @lang('igniter.user::default.login.label_remember')
                </label>
            </div>
            <x-igniter-orange::forms.error field="form.remember" class="text-danger"/>
        </div>

        <div class="form-group">
            <div class="row">
                <div class="col-12">
                    <button
                        type="submit"
                        class="btn btn-primary w-100 btn-lg"
                        wire:loading.class="disabled"
                    >@lang('igniter.user::default.login.button_login')</button>
                </div>
            </div>
        </div>
    </x-igniter-orange::forms.form>
</div>
