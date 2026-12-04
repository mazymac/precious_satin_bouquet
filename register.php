<?php
require_once 'config.php';

if (user()) {
    redirect('profile.php');
}

$page_title = 'Create Account · ' . SHOP_NAME;

require 'header.php';
?>

<div class="form-card register-card">

    <div class="eyebrow">WELCOME TO PRECIOUS SATIN</div>

    <h1 style="font:700 54px 'Cormorant Garamond'; margin:5px 0;">
        Create your customer account
    </h1>

    <p class="muted">
        You can browse our bouquets without an account.
        Create an account to personalize bouquets, save your details,
        checkout, and track your orders.
    </p>

    <form
        method="post"
        action="register_action.php"
        id="registerForm"
        autocomplete="on"
        novalidate
    >

        <input
            type="hidden"
            name="csrf"
            value="<?= e(csrf_token()) ?>"
        >

        <div class="form-grid">

            <!-- FULL NAME -->
            <div class="field">

                <label for="fullName">
                    Full name
                    <span class="required">*</span>
                </label>

                <input
                    id="fullName"
                    type="text"
                    name="full_name"
                    required
                    autocomplete="name"
                    maxlength="150"
                    placeholder="Your full name"
                >

            </div>


            <!-- USERNAME -->
            <div class="field">

                <label for="username">
                    Username
                    <span class="required">*</span>
                </label>

                <input
                    id="username"
                    type="text"
                    name="username"
                    required
                    minlength="3"
                    maxlength="60"
                    pattern="[A-Za-z0-9_.-]{3,60}"
                    autocomplete="username"
                    placeholder="Choose a username"
                >

                <div class="help">
                    3–60 characters. Letters, numbers, dots,
                    underscores, and hyphens only.
                </div>

            </div>


            <!-- EMAIL -->
            <div class="field">

                <label for="email">
                    Email address
                    <span class="required">*</span>
                </label>

                <input
                    id="email"
                    type="email"
                    name="email"
                    required
                    maxlength="190"
                    autocomplete="email"
                    placeholder="you@example.com"
                >

            </div>


            <!-- FACEBOOK -->
            <div class="field">

                <label for="facebook">
                    Facebook account
                </label>

                <input
                    id="facebook"
                    type="text"
                    name="facebook"
                    maxlength="255"
                    autocomplete="url"
                    placeholder="facebook.com/yourprofile"
                >

                <div class="help">
                    Optional. You can add or change this later
                    from your profile.
                </div>

            </div>


            <!-- PASSWORD -->
            <div class="field full">

                <label for="regPass">
                    Password
                    <span class="required">*</span>
                </label>

                <div class="password-input-wrap">

                    <input
                        id="regPass"
                        type="password"
                        name="password"
                        required
                        minlength="8"
                        maxlength="255"
                        autocomplete="new-password"
                        placeholder="Create a strong password"
                        aria-describedby="passwordHelp passlabel"
                    >

                    <button
                        type="button"
                        class="password-eye"
                        id="togglePassword"
                        aria-label="Show password"
                        title="Show password"
                    >
                        👁
                    </button>

                </div>


                <!-- PASSWORD SUGGESTION -->
                <div
                    id="passwordSuggestion"
                    class="password-suggestion"
                    hidden
                >

                    <div class="suggestion-title">

                        <strong>
                            Suggested secure password
                        </strong>

                    </div>

                    <div class="suggestion-password-row">

                        <code id="suggestedPassword"></code>

                        <button
                            type="button"
                            class="btn secondary small"
                            id="usePassword"
                        >
                            Use password
                        </button>

                    </div>

                    <div class="help">

                        This password was generated securely for you.
                        You can use it or create your own.

                    </div>

                    <button
                        type="button"
                        class="suggestion-own-password"
                        id="createOwnPassword"
                    >
                        Create your own instead
                    </button>

                </div>


                <!-- SUGGEST PASSWORD -->
                <button
                    type="button"
                    class="btn secondary small suggest-password-btn"
                    id="suggestPassword"
                >
                    Suggest a secure password
                </button>


                <!-- PASSWORD STRENGTH -->
                <div class="password-meter">

                    <span
                        id="passbar"
                        style="width:0%; background-color:#ddd;"
                    ></span>

                </div>

                <div
                    class="help"
                    id="passwordHelp"
                >

                    Password strength:
                    <strong id="passlabel">
                        Not entered
                    </strong>

                </div>


                <!-- PASSWORD REQUIREMENTS -->
                <div class="password-requirements">

                    <span id="reqLength">
                        ✓ At least 8 characters
                    </span>

                    <span id="reqUpper">
                        ✓ One uppercase letter
                    </span>

                    <span id="reqLower">
                        ✓ One lowercase letter
                    </span>

                    <span id="reqNumber">
                        ✓ One number
                    </span>

                    <span id="reqSpecial">
                        ✓ One special character
                    </span>

                </div>

            </div>


            <!-- CONFIRM PASSWORD -->
            <div class="field full">

                <label for="confirmPassword">
                    Confirm password
                    <span class="required">*</span>
                </label>

                <div class="password-input-wrap">

                    <input
                        id="confirmPassword"
                        type="password"
                        name="confirm_password"
                        required
                        minlength="8"
                        maxlength="255"
                        autocomplete="new-password"
                        placeholder="Enter your password again"
                    >

                    <button
                        type="button"
                        class="password-eye"
                        id="toggleConfirmPassword"
                        aria-label="Show password"
                        title="Show password"
                    >
                        👁
                    </button>

                </div>

                <div
                    class="help"
                    id="matchMessage"
                ></div>

            </div>

        </div>


        <!-- REQUIRED FIELD NOTE -->
        <div class="required-note">
            <span class="required">*</span>
            Required fields
        </div>


        <!-- SUBMIT -->
        <button
            class="btn"
            type="submit"
            id="createAccountButton"
        >
            Create account
        </button>

    </form>

</div>


<style>

/* =========================================
   REQUIRED FIELD
========================================= */

.required {
    color: #b84a55;
    font-weight: 700;
}

.required-note {
    margin-top: 12px;
    margin-bottom: 18px;

    font-size: 12px;
    color: #777;
}


/* =========================================
   PASSWORD INPUT
========================================= */

.password-input-wrap {
    position: relative;
    width: 100%;
}

.password-input-wrap input {
    width: 100%;
    padding-right: 52px;
}

.password-eye {
    position: absolute;

    right: 10px;
    top: 50%;

    transform: translateY(-50%);

    border: 0;
    background: transparent;

    width: 38px;
    height: 38px;

    cursor: pointer;

    font-size: 17px;

    opacity: .65;
}

.password-eye:hover {
    opacity: 1;
}


/* =========================================
   PASSWORD SUGGESTION
========================================= */

.password-suggestion {
    margin-top: 12px;
    padding: 16px;

    border: 1px solid rgba(130, 90, 140, .2);

    border-radius: 14px;

    background: rgba(250, 244, 252, .9);
}

.suggestion-title {
    margin-bottom: 10px;
}

.suggestion-password-row {
    display: flex;

    align-items: center;

    gap: 10px;

    flex-wrap: wrap;
}

.suggestion-password-row code {
    flex: 1;

    min-width: 200px;

    padding: 11px 13px;

    border-radius: 9px;

    background: #fff;

    border: 1px solid rgba(0,0,0,.08);

    font-family: monospace;

    font-size: 14px;

    word-break: break-all;
}

.suggestion-own-password {
    margin-top: 10px;

    border: 0;

    background: transparent;

    padding: 0;

    cursor: pointer;

    text-decoration: underline;

    font: inherit;
}

.suggest-password-btn {
    margin-top: 10px;
}


/* =========================================
   PASSWORD STRENGTH
========================================= */

.password-meter {
    width: 100%;

    height: 7px;

    margin-top: 14px;

    border-radius: 99px;

    background: #eee;

    overflow: hidden;
}

.password-meter span {
    display: block;

    height: 100%;

    width: 0%;

    border-radius: inherit;

    transition:
        width .25s ease,
        background-color .25s ease;
}


/* =========================================
   PASSWORD REQUIREMENTS
========================================= */

.password-requirements {

    display: grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap: 5px 15px;

    margin-top: 9px;

    font-size: 12px;

    color: #777;
}


/* =========================================
   MOBILE
========================================= */

@media (max-width: 600px) {

    .password-requirements {
        grid-template-columns: 1fr;
    }

    .suggestion-password-row {
        flex-direction: column;

        align-items: stretch;
    }

    .suggestion-password-row .btn {
        width: 100%;
    }

}

</style>


<script>
(function () {

    'use strict';


    /* =========================================
       ELEMENTS
    ========================================= */

    const form =
        document.getElementById('registerForm');

    const password =
        document.getElementById('regPass');

    const confirmPassword =
        document.getElementById('confirmPassword');

    const passbar =
        document.getElementById('passbar');

    const passlabel =
        document.getElementById('passlabel');

    const suggestionBox =
        document.getElementById('passwordSuggestion');

    const suggestedPassword =
        document.getElementById('suggestedPassword');

    const suggestButton =
        document.getElementById('suggestPassword');

    const usePasswordButton =
        document.getElementById('usePassword');

    const createOwnButton =
        document.getElementById('createOwnPassword');

    const togglePassword =
        document.getElementById('togglePassword');

    const toggleConfirmPassword =
        document.getElementById('toggleConfirmPassword');

    const matchMessage =
        document.getElementById('matchMessage');

    const reqLength =
        document.getElementById('reqLength');

    const reqUpper =
        document.getElementById('reqUpper');

    const reqLower =
        document.getElementById('reqLower');

    const reqNumber =
        document.getElementById('reqNumber');

    const reqSpecial =
        document.getElementById('reqSpecial');


    /* =========================================
       SECURE PASSWORD GENERATOR
    ========================================= */

    function generateSecurePassword() {

        const uppercase =
            'ABCDEFGHJKLMNPQRSTUVWXYZ';

        const lowercase =
            'abcdefghijkmnopqrstuvwxyz';

        const numbers =
            '23456789';

        const special =
            '!@#$%^&*_-+=';

        const all =
            uppercase +
            lowercase +
            numbers +
            special;


        function randomChar(source) {

            const array =
                new Uint32Array(1);

            crypto.getRandomValues(array);

            return source[
                array[0] % source.length
            ];
        }


        /*
         * Guarantee that the password contains
         * every required character category.
         */

        let result = '';

        result += randomChar(uppercase);
        result += randomChar(lowercase);
        result += randomChar(numbers);
        result += randomChar(special);


        /*
         * Add additional random characters.
         */

        while (result.length < 16) {

            result += randomChar(all);

        }


        /*
         * Shuffle the password so the first
         * characters are not predictable.
         */

        const chars =
            result.split('');

        for (
            let i = chars.length - 1;
            i > 0;
            i--
        ) {

            const array =
                new Uint32Array(1);

            crypto.getRandomValues(array);

            const j =
                array[0] % (i + 1);

            [
                chars[i],
                chars[j]
            ] = [
                chars[j],
                chars[i]
            ];
        }


        return chars.join('');
    }


    /* =========================================
       PASSWORD STRENGTH
    ========================================= */

    function updateStrength() {

        const value =
            password.value;


        const hasLength =
            value.length >= 8;

        const hasUpper =
            /[A-Z]/.test(value);

        const hasLower =
            /[a-z]/.test(value);

        const hasNumber =
            /[0-9]/.test(value);

        const hasSpecial =
            /[^A-Za-z0-9]/.test(value);


        let score = 0;


        if (hasLength) {
            score++;
        }

        if (hasUpper) {
            score++;
        }

        if (hasLower) {
            score++;
        }

        if (hasNumber) {
            score++;
        }

        if (hasSpecial) {
            score++;
        }


        /*
         * Requirement visibility.
         */

        reqLength.style.opacity =
            hasLength ? '1' : '.45';

        reqUpper.style.opacity =
            hasUpper ? '1' : '.45';

        reqLower.style.opacity =
            hasLower ? '1' : '.45';

        reqNumber.style.opacity =
            hasNumber ? '1' : '.45';

        reqSpecial.style.opacity =
            hasSpecial ? '1' : '.45';


        /*
         * No password.
         */

        if (!value) {

            passbar.style.width = '0%';

            passbar.style.backgroundColor =
                '#ddd';

            passlabel.textContent =
                'Not entered';

            passlabel.style.color =
                '#777';

            checkPasswordMatch();

            return;
        }


        /*
         * WEAK
         * Red
         */

        if (score <= 2) {

            passbar.style.width =
                '35%';

            passbar.style.backgroundColor =
                '#d9534f';

            passlabel.textContent =
                'Weak';

            passlabel.style.color =
                '#d9534f';
        }


        /*
         * MEDIUM
         * Orange
         */

        else if (score === 3 || score === 4) {

            passbar.style.width =
                '70%';

            passbar.style.backgroundColor =
                '#e89b35';

            passlabel.textContent =
                'Medium';

            passlabel.style.color =
                '#e89b35';
        }


        /*
         * STRONG
         * Green
         */

        else {

            passbar.style.width =
                '100%';

            passbar.style.backgroundColor =
                '#4f9d69';

            passlabel.textContent =
                'Strong';

            passlabel.style.color =
                '#4f9d69';
        }


        checkPasswordMatch();
    }


    /* =========================================
       PASSWORD MATCH
    ========================================= */

    function checkPasswordMatch() {

        if (!confirmPassword.value) {

            matchMessage.textContent =
                '';

            return;
        }


        if (
            password.value ===
            confirmPassword.value
        ) {

            matchMessage.textContent =
                'Passwords match.';

            matchMessage.style.color =
                '#4f9d69';

        } else {

            matchMessage.textContent =
                'Passwords do not match.';

            matchMessage.style.color =
                '#d9534f';
        }
    }


    /* =========================================
       SUGGEST PASSWORD
    ========================================= */

    suggestButton.addEventListener(
        'click',
        function () {

            const generated =
                generateSecurePassword();

            suggestedPassword.textContent =
                generated;

            suggestionBox.hidden =
                false;

        }
    );


    /* =========================================
       USE SUGGESTED PASSWORD
    ========================================= */

    usePasswordButton.addEventListener(
        'click',
        function () {

            const generated =
                suggestedPassword.textContent;


            /*
             * Put the generated password
             * into the actual password field.
             */

            password.value =
                generated;


            /*
             * Show it to the customer.
             */

            password.type =
                'text';

            togglePassword.textContent =
                '🙈';

            togglePassword.setAttribute(
                'aria-label',
                'Hide password'
            );

            togglePassword.setAttribute(
                'title',
                'Hide password'
            );


            /*
             * Put it into confirmation too.
             */

            confirmPassword.value =
                generated;

            confirmPassword.type =
                'text';

            toggleConfirmPassword.textContent =
                '🙈';


            updateStrength();

            checkPasswordMatch();


            /*
             * Close suggestion box.
             */

            suggestionBox.hidden =
                true;

        }
    );


    /* =========================================
       CREATE OWN PASSWORD
    ========================================= */

    createOwnButton.addEventListener(
        'click',
        function () {

            suggestionBox.hidden =
                true;

            password.focus();

        }
    );


    /* =========================================
       SHOW / HIDE PASSWORD
    ========================================= */

    togglePassword.addEventListener(
        'click',
        function () {

            if (
                password.type ===
                'password'
            ) {

                password.type =
                    'text';

                this.textContent =
                    '🙈';

                this.setAttribute(
                    'aria-label',
                    'Hide password'
                );

                this.setAttribute(
                    'title',
                    'Hide password'
                );

            } else {

                password.type =
                    'password';

                this.textContent =
                    '👁';

                this.setAttribute(
                    'aria-label',
                    'Show password'
                );

                this.setAttribute(
                    'title',
                    'Show password'
                );
            }

        }
    );


    /* =========================================
       SHOW / HIDE CONFIRM PASSWORD
    ========================================= */

    toggleConfirmPassword.addEventListener(
        'click',
        function () {

            if (
                confirmPassword.type ===
                'password'
            ) {

                confirmPassword.type =
                    'text';

                this.textContent =
                    '🙈';

            } else {

                confirmPassword.type =
                    'password';

                this.textContent =
                    '👁';
            }

        }
    );


    /* =========================================
       LIVE EVENTS
    ========================================= */

    password.addEventListener(
        'input',
        updateStrength
    );

    confirmPassword.addEventListener(
        'input',
        checkPasswordMatch
    );


    /* =========================================
       FORM VALIDATION
    ========================================= */

    form.addEventListener(
        'submit',
        function (event) {

            const fullName =
                document.getElementById(
                    'fullName'
                );

            const username =
                document.getElementById(
                    'username'
                );

            const email =
                document.getElementById(
                    'email'
                );


            /*
             * Browser-style required validation.
             */

            if (
                !fullName.value.trim() ||
                !username.value.trim() ||
                !email.value.trim() ||
                !password.value ||
                !confirmPassword.value
            ) {

                event.preventDefault();

                showAppNotice(
                    'Please complete all required fields.'
                );

                return;
            }


            /*
             * Username validation.
             */

            const usernamePattern =
                /^[A-Za-z0-9_.-]{3,60}$/;


            if (
                !usernamePattern.test(
                    username.value
                )
            ) {

                event.preventDefault();

                showAppNotice(
                    'Username must be 3–60 characters and may contain only letters, numbers, dots, underscores, and hyphens.'
                ).then(function () {
                    username.focus();
                });

                return;
            }


            /*
             * Password requirements.
             */

            const strongEnough =
                password.value.length >= 8 &&
                /[A-Z]/.test(password.value) &&
                /[a-z]/.test(password.value) &&
                /[0-9]/.test(password.value) &&
                /[^A-Za-z0-9]/.test(password.value);


            if (!strongEnough) {

                event.preventDefault();

                showAppNotice(
                    'Please create a stronger password. Your password must contain at least 8 characters, including an uppercase letter, lowercase letter, number, and special character.'
                ).then(function () {
                    password.focus();
                });

                return;
            }


            /*
             * Password confirmation.
             */

            if (
                password.value !==
                confirmPassword.value
            ) {

                event.preventDefault();

                showAppNotice(
                    'Your passwords do not match.'
                ).then(function () {
                    confirmPassword.focus();
                });

                return;
            }

        }
    );


    /*
     * Initial state.
     *
     * No password is generated here.
     */

    updateStrength();

})();
</script>


<?php
require 'footer.php';
?>