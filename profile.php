<script src="assets/js/custom-select.js"></script>

<?php

require_once 'config.php';
require_login();

$me = user();

$page_title = 'My Profile · ' . SHOP_NAME;

require 'header.php';

?>

<main class="profile-page">

    <!-- PAGE HEADER -->
    <div class="section-head profile-page-head">

        <div>
            <div class="eyebrow">YOUR ACCOUNT</div>

            <h2>Personal Information</h2>

            <p class="muted">
                Manage your profile, delivery address, location, and password.
            </p>
        </div>

        <a
            class="btn secondary"
            href="logout.php"
        >
            Logout
        </a>

    </div>


    <div class="profile-grid">

        <!-- =========================================
             LEFT PROFILE NAVIGATION
        ========================================== -->
        <aside class="profile-nav">

            <div class="profile-avatar-box">

                <img
                    class="avatar"
                    src="<?= e(!empty($me['avatar']) ? $me['avatar'] : 'assets/img/PS.jpg') ?>"
                    alt="Profile photo"
                    id="profileAvatarPreview"
                >

                <p class="help">
                    Profile photo · Maximum 2 MB
                </p>

            </div>


            <a
                class="btn secondary small profile-side-link"
                href="notifications.php"
            >
                Notifications
            </a>


            <a
                class="btn secondary small profile-side-link"
                href="twofa.php"
            >
                Two-step verification
            </a>


            <button
                type="button"
                class="profile-nav-button active"
                data-target="personal"
            >
                Personal Info
            </button>


            <button
                type="button"
                class="profile-nav-button"
                data-target="delivery"
            >
                Delivery Address
            </button>


            <button
                type="button"
                class="profile-nav-button"
                data-target="password"
            >
                Change Password
            </button>

        </aside>


        <!-- =========================================
             PROFILE CONTENT
        ========================================== -->
        <section class="profile-content">

            <form
                method="post"
                action="profile_action.php"
                enctype="multipart/form-data"
                id="profileForm"
            >

                <input
                    type="hidden"
                    name="csrf"
                    value="<?= e(csrf_token()) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="profile"
                >


                <!-- =================================
                     PERSONAL INFORMATION
                ================================== -->
                <section
                    id="personal"
                    class="profile-section"
                >

                    <div class="profile-section-heading">

                        <div>
                            <div class="eyebrow">
                                YOUR DETAILS
                            </div>

                            <h3>Personal Information</h3>

                            <p class="muted">
                                Keep your customer information up to date.
                            </p>
                        </div>

                    </div>


                    <div class="form-grid">

                        <!-- PROFILE PHOTO -->
                        <div class="field full">

                            <label for="avatar">
                                Profile photo
                            </label>

                            <input
                                id="avatar"
                                type="file"
                                name="avatar"
                                accept="image/jpeg,image/png,image/webp,image/gif"
                            >

                            <div class="help">
                                JPG, PNG, WEBP, or GIF.
                                Maximum file size: 2 MB.
                            </div>

                        </div>


                        <!-- FULL NAME -->
                        <div class="field full">

                            <label for="full_name">
                                Full name
                                <span class="required">*</span>
                            </label>

                            <input
                                id="full_name"
                                type="text"
                                name="full_name"
                                value="<?= e($me['full_name'] ?? '') ?>"
                                maxlength="150"
                                autocomplete="name"
                                required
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
                                value="<?= e($me['username'] ?? '') ?>"
                                maxlength="60"
                                autocomplete="username"
                                required
                            >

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
                                value="<?= e($me['email'] ?? '') ?>"
                                maxlength="190"
                                autocomplete="email"
                                required
                            >

                        </div>


                        <!-- PHONE -->
                        <div class="field">

                            <label for="phone">
                                Phone number
                            </label>

                            <input
                                id="phone"
                                type="tel"
                                name="phone"
                                value="<?= e($me['phone'] ?? '') ?>"
                                maxlength="11"
                                minlength="11"
                                pattern="[0-9]{11}"
                                inputmode="numeric"
                                placeholder="09123456789"
                            >

                            <div class="help">
                                Enter exactly 11 digits.
                                No spaces, dashes, or letters.
                            </div>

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
                                value="<?= e($me['facebook'] ?? '') ?>"
                                maxlength="255"
                                placeholder="facebook.com/yourprofile"
                            >

                            <div class="help">
                                Optional.
                            </div>

                        </div>


                        <!-- GENDER -->
                        <div class="field">

                            <label for="gender">
                                Gender
                            </label>

                            <?php
                            $gender = $me['gender'] ?? '';
                            ?>

                            <select
                                id="gender"
                                name="gender"
                            >

                                <option value="">
                                    Select gender
                                </option>

                                <option
                                    value="Female"
                                    <?= $gender === 'Female' ? 'selected' : '' ?>
                                >
                                    Female
                                </option>

                                <option
                                    value="Male"
                                    <?= $gender === 'Male' ? 'selected' : '' ?>
                                >
                                    Male
                                </option>

                                <option
                                    value="Prefer not to say"
                                    <?= $gender === 'Prefer not to say' ? 'selected' : '' ?>
                                >
                                    Prefer not to say
                                </option>

                            </select>

                        </div>

                    </div>

                </section>


                <!-- =================================
                     DELIVERY ADDRESS
                ================================== -->
                <section
                    id="delivery"
                    class="profile-section"
                >

                    <div class="profile-section-heading">

                        <div>

                            <div class="eyebrow">
                                DELIVERY
                            </div>

                            <h3>Delivery Address</h3>

                            <p class="muted">
                                Enter your address and pin your exact
                                delivery location on the map.
                            </p>

                        </div>

                    </div>


                    <div class="form-grid">

                        <!-- STREET -->
                        <div class="field full">

                            <label for="address_line">
                                Street / House / Building
                                <span class="required">*</span>
                            </label>

                            <input
                                id="address_line"
                                type="text"
                                name="address_line"
                                value="<?= e($me['address_line'] ?? '') ?>"
                                maxlength="255"
                                placeholder="House / building number and street"
                                autocomplete="street-address"
                                required
                            >

                            <div class="help">
                                Enter your complete street or house address.
                            </div>

                        </div>


                        <!-- CITY -->
                        <div class="field">

                            <label for="city">
                                City / Municipality
                                <span class="required">*</span>
                            </label>

                            <select
                                id="city"
                                name="city"
                                required
                            >
                                <option value="">Select city / municipality</option>
                                <?php
                                $savedCity = trim((string)($me['city'] ?? ''));
                                $cityOptions = [
                                    'Tagoloan' => '9001',
                                    'Villanueva' => '9002',
                                    'Jasaan' => '9003',
                                    'Balingasag' => '9005',
                                    'Lagonglong' => '9006',
                                    'Salay' => '9007',
                                ];
                                foreach ($cityOptions as $cityName => $zip):
                                ?>
                                    <option
                                        value="<?= e($cityName) ?>"
                                        data-postal="<?= e($zip) ?>"
                                        <?= $savedCity === $cityName ? 'selected' : '' ?>
                                    >
                                        <?= e($cityName) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <div class="help">
                                Delivery area: Tagoloan through Salay, Misamis Oriental.
                            </div>

                        </div>


                        <!-- BARANGAY -->
                        <div class="field">

                            <label for="barangay">
                                Barangay
                                <span class="required">*</span>
                            </label>

                            <select
                                id="barangay"
                                name="barangay"
                                required
                                disabled
                            >
                                <option value="">Select city first</option>
                            </select>

                        </div>


                        <!-- PROVINCE -->
                        <div class="field">

                            <label for="province">
                                Province
                                <span class="required">*</span>
                            </label>

                            <input
                                id="province"
                                type="text"
                                name="province"
                                value="Misamis Oriental"
                                readonly
                            >

                        </div>


                        <!-- POSTAL CODE -->
                        <div class="field">

                            <label for="postal_code">
                                Postal code
                                <span class="required">*</span>
                            </label>

                            <input
                                id="postal_code"
                                type="text"
                                name="postal_code"
                                value="<?= e($me['postal_code'] ?? '') ?>"
                                maxlength="4"
                                inputmode="numeric"
                                pattern="[0-9]{4}"
                                readonly
                                required
                            >

                            <div class="help">
                                Automatically filled from the selected city / municipality.
                            </div>

                        </div>


                        <!-- MAP -->
                        <div class="field full">

                            <label>
                                Pin your exact location
                            </label>

                            <div
                                id="profileMap"
                                class="map profile-map"
                            >
                                <div class="map-loading">
                                    Loading map...
                                </div>
                            </div>


                            <div class="map-actions">

                                <button
                                    type="button"
                                    class="btn secondary small"
                                    id="useCurrentLocation"
                                >
                                    Use my current location
                                </button>

                                <span
                                    class="help"
                                    id="locationStatus"
                                ></span>

                            </div>


                            <input
                                type="hidden"
                                id="profile_lat"
                                name="latitude"
                                value="<?= e($me['latitude'] ?? '') ?>"
                            >

                            <input
                                type="hidden"
                                id="profile_lng"
                                name="longitude"
                                value="<?= e($me['longitude'] ?? '') ?>"
                            >

                        </div>

                    </div>

                </section>


                <!-- =================================
                     CHANGE PASSWORD
                ================================== -->
                <section
                    id="password"
                    class="profile-section"
                >

                    <div class="profile-section-heading">

                        <div>

                            <div class="eyebrow">
                                SECURITY
                            </div>

                            <h3>Change Password</h3>

                            <p class="muted">
                                Leave these fields empty if you do not
                                want to change your password.
                            </p>

                        </div>

                    </div>


                    <div class="form-grid">

                        <!-- CURRENT PASSWORD -->
                        <div class="field full">

                            <label for="current_password">
                                Current password
                            </label>

                            <input
                                id="current_password"
                                type="password"
                                name="current_password"
                                autocomplete="current-password"
                                placeholder="Enter your current password"
                            >

                        </div>


                        <!-- NEW PASSWORD -->
                        <div class="field">

                            <label for="newPass">
                                New password
                            </label>

                            <div class="password-input-wrap">

                                <input
                                    id="newPass"
                                    type="password"
                                    name="new_password"
                                    minlength="8"
                                    maxlength="255"
                                    autocomplete="new-password"
                                    placeholder="Create a new password"
                                >

                                <button
                                    type="button"
                                    class="password-eye"
                                    id="toggleNewPassword"
                                    aria-label="Show password"
                                    title="Show password"
                                >
                                    👁
                                </button>

                            </div>

                        </div>


                        <!-- CONFIRM NEW PASSWORD -->
                        <div class="field">

                            <label for="confirmNewPass">
                                Confirm new password
                            </label>

                            <div class="password-input-wrap">

                                <input
                                    id="confirmNewPass"
                                    type="password"
                                    name="confirm_new_password"
                                    minlength="8"
                                    maxlength="255"
                                    autocomplete="new-password"
                                    placeholder="Enter the new password again"
                                >

                                <button
                                    type="button"
                                    class="password-eye"
                                    id="toggleConfirmNewPassword"
                                    aria-label="Show password"
                                    title="Show password"
                                >
                                    👁
                                </button>

                            </div>

                        </div>


                        <!-- PASSWORD STRENGTH -->
                        <div class="field full">

                            <div class="password-meter">
                                <span
                                    id="newbar"
                                    style="width:0%;"
                                ></span>
                            </div>

                            <div class="help">
                                New password strength:
                                <strong id="newlabel">
                                    Not entered
                                </strong>
                            </div>

                            <div
                                id="passwordMatch"
                                class="help"
                            ></div>

                        </div>

                    </div>

                </section>


                <!-- =================================
                     SAVE
                ================================== -->
                <div class="actions profile-save-actions">

                    <button
                        class="btn"
                        type="submit"
                        id="saveProfileButton"
                    >
                        Save profile
                    </button>

                </div>

            </form>

        </section>

    </div>

</main>


<style>

/* ==================================================
   PROFILE PAGE
================================================== */

.profile-page {
    max-width: 1200px;
    margin: 0 auto;
    padding: 42px 24px 80px;
}

.profile-page-head {
    margin-bottom: 28px;
}

.profile-page-head h2 {
    margin-bottom: 5px;
}

.profile-grid {
    display: grid;
    grid-template-columns: 250px minmax(0, 1fr);
    gap: 24px;
    align-items: start;
}


/* ==================================================
   SIDEBAR
================================================== */

.profile-nav {
    position: sticky;
    top: 90px;

    background: #fff;
    border: 1px solid var(--ps-border, #eadde3);
    border-radius: 18px;
    padding: 20px;

    box-shadow:
        0 8px 28px rgba(94, 70, 88, .06);
}

.profile-avatar-box {
    text-align: center;
    margin-bottom: 18px;
}

.profile-avatar-box .avatar {
    width: 110px;
    height: 110px;

    object-fit: cover;

    border-radius: 50%;

    display: block;
    margin: 0 auto 10px;

    border: 4px solid #f3e7ed;
    background: #faf6f8;
}

.profile-side-link {
    display: block;
    width: 100%;
    text-align: center;
    margin-bottom: 10px;
}

.profile-nav-button {
    width: 100%;

    border: 1px solid transparent;
    background: transparent;

    color: #766b72;

    text-align: left;

    padding: 11px 13px;

    border-radius: 10px;

    font: inherit;

    cursor: pointer;

    margin-top: 4px;

    transition:
        background .2s ease,
        color .2s ease,
        border-color .2s ease;
}

.profile-nav-button:hover {
    background: #faf4f7;
    color: #9a6078;
}

.profile-nav-button.active {
    background: #f6e9ef;
    color: #96566f;
    border-color: #e2cbd5;
    font-weight: 600;
}


/* ==================================================
   CONTENT
================================================== */

.profile-content {
    min-width: 0;
}

.profile-section {
    background: #fff;

    border: 1px solid var(--ps-border, #eadde3);

    border-radius: 18px;

    padding: 28px;

    margin-bottom: 22px;

    box-shadow:
        0 8px 28px rgba(94, 70, 88, .05);

    scroll-margin-top: 100px;
}

.profile-section-heading {
    margin-bottom: 22px;
}

.profile-section-heading h3 {
    margin: 4px 0 5px;

    font-family:
        'Cormorant Garamond',
        Georgia,
        serif;

    font-size: 30px;

    color: #51444d;
}

.profile-section-heading p {
    margin: 0;
}


/* ==================================================
   REQUIRED
================================================== */

.required {
    color: #b84a55;
    font-weight: 700;
}


/* ==================================================
   PASSWORD
================================================== */

.password-input-wrap {
    position: relative;
    width: 100%;
}

.password-input-wrap input {
    width: 100%;
    padding-right: 50px;
}

.password-eye {
    position: absolute;

    right: 8px;
    top: 50%;

    transform: translateY(-50%);

    width: 38px;
    height: 38px;

    border: 0;

    background: transparent;

    cursor: pointer;

    font-size: 17px;

    opacity: .65;
}

.password-eye:hover {
    opacity: 1;
}

.password-meter {
    width: 100%;
    height: 7px;

    margin-top: 4px;

    border-radius: 99px;

    background: #eee;

    overflow: hidden;
}

.password-meter span {
    display: block;

    height: 100%;

    width: 0;

    border-radius: inherit;

    background: #ddd;

    transition:
        width .25s ease,
        background-color .25s ease;
}


/* ==================================================
   MAP
================================================== */

.profile-map {
    width: 100%;
    min-height: 360px;

    border-radius: 14px;

    overflow: hidden;

    background: #f5f1f3;

    border: 1px solid var(--ps-border, #eadde3);

    position: relative;
}

.map-loading {
    position: absolute;

    inset: 0;

    display: grid;
    place-items: center;

    color: #8c7e86;

    font-size: 13px;

    background: #faf7f8;
}

.map-actions {
    display: flex;

    align-items: center;

    gap: 12px;

    flex-wrap: wrap;

    margin-top: 9px;
}


/* ==================================================
   SAVE
================================================== */

.profile-save-actions {
    display: flex;

    justify-content: flex-end;

    padding-bottom: 20px;
}


/* ==================================================
   MOBILE
================================================== */

@media (max-width: 850px) {

    .profile-grid {
        grid-template-columns: 1fr;
    }

    .profile-nav {
        position: static;
    }

    .profile-nav-button {
        width: auto;
        margin-right: 5px;
    }

}

@media (max-width: 600px) {

    .profile-page {
        padding:
            28px 14px
            60px;
    }

    .profile-section {
        padding: 20px;
        border-radius: 14px;
    }

    .profile-page-head {
        align-items: flex-start;
        gap: 15px;
    }

    .profile-page-head .btn {
        white-space: nowrap;
    }

    .profile-nav {
        padding: 16px;
    }

    .profile-nav-button {
        display: block;
        width: 100%;
        margin-right: 0;
    }

    .profile-map {
        min-height: 300px;
    }

}

</style>


<script>

(function () {

    'use strict';


    /* ==================================================
       NAVIGATION
    ================================================== */

    const navButtons =
        document.querySelectorAll(
            '.profile-nav-button'
        );


    navButtons.forEach(function (button) {

        button.addEventListener(
            'click',
            function () {

                const targetId =
                    this.getAttribute('data-target');

                const target =
                    document.getElementById(targetId);

                if (!target) {
                    return;
                }


                navButtons.forEach(
                    function (item) {
                        item.classList.remove('active');
                    }
                );

                this.classList.add('active');


                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });

            }
        );

    });


    /* ==================================================
       PROFILE PHOTO PREVIEW
    ================================================== */

    const avatarInput =
        document.getElementById('avatar');

    const avatarPreview =
        document.getElementById(
            'profileAvatarPreview'
        );


    if (avatarInput && avatarPreview) {

        avatarInput.addEventListener(
            'change',
            function () {

                const file =
                    this.files &&
                    this.files[0];

                if (!file) {
                    return;
                }


                if (
                    file.size >
                    2 * 1024 * 1024
                ) {

                    showAppNotice(
                        'Profile photo must be 2 MB or smaller.'
                    );

                    this.value = '';

                    return;
                }


                if (
                    !file.type.startsWith('image/')
                ) {

                    showAppNotice(
                        'Please select a valid image file.'
                    );

                    this.value = '';

                    return;
                }


                const reader =
                    new FileReader();


                reader.onload =
                    function (event) {

                        avatarPreview.src =
                            event.target.result;

                    };


                reader.readAsDataURL(file);

            }
        );

    }


    /* ==================================================
       PHONE NUMBER
       ONLY 11 DIGITS
    ================================================== */

    const phone =
        document.getElementById('phone');


    if (phone) {

        phone.addEventListener(
            'input',
            function () {

                this.value =
                    this.value
                    .replace(/\D/g, '')
                    .slice(0, 11);

            }
        );

    }


    /* ==================================================
       PASSWORD STRENGTH
    ================================================== */

    const newPassword =
        document.getElementById('newPass');

    const newBar =
        document.getElementById('newbar');

    const newLabel =
        document.getElementById('newlabel');

    const confirmNewPassword =
        document.getElementById(
            'confirmNewPass'
        );

    const passwordMatch =
        document.getElementById(
            'passwordMatch'
        );


    function updatePasswordStrength() {

        if (!newPassword) {
            return;
        }


        const value =
            newPassword.value;


        if (!value) {

            newBar.style.width =
                '0%';

            newBar.style.backgroundColor =
                '#ddd';

            newLabel.textContent =
                'Not entered';

            newLabel.style.color =
                '#777';

            checkPasswordMatch();

            return;
        }


        let score = 0;


        if (value.length >= 8) {
            score++;
        }

        if (/[A-Z]/.test(value)) {
            score++;
        }

        if (/[a-z]/.test(value)) {
            score++;
        }

        if (/[0-9]/.test(value)) {
            score++;
        }

        if (/[^A-Za-z0-9]/.test(value)) {
            score++;
        }


        if (score <= 2) {

            newBar.style.width =
                '35%';

            newBar.style.backgroundColor =
                '#d9534f';

            newLabel.textContent =
                'Weak';

            newLabel.style.color =
                '#d9534f';

        } else if (score <= 4) {

            newBar.style.width =
                '70%';

            newBar.style.backgroundColor =
                '#e89b35';

            newLabel.textContent =
                'Medium';

            newLabel.style.color =
                '#e89b35';

        } else {

            newBar.style.width =
                '100%';

            newBar.style.backgroundColor =
                '#4f9d69';

            newLabel.textContent =
                'Strong';

            newLabel.style.color =
                '#4f9d69';

        }


        checkPasswordMatch();

    }


    function checkPasswordMatch() {

        if (!confirmNewPassword || !passwordMatch) {
            return;
        }


        if (!confirmNewPassword.value) {

            passwordMatch.textContent =
                '';

            return;
        }


        if (
            newPassword.value ===
            confirmNewPassword.value
        ) {

            passwordMatch.textContent =
                'Passwords match.';

            passwordMatch.style.color =
                '#4f9d69';

        } else {

            passwordMatch.textContent =
                'Passwords do not match.';

            passwordMatch.style.color =
                '#d9534f';

        }

    }


    if (newPassword) {

        newPassword.addEventListener(
            'input',
            updatePasswordStrength
        );

    }


    if (confirmNewPassword) {

        confirmNewPassword.addEventListener(
            'input',
            checkPasswordMatch
        );

    }


    /* ==================================================
       SHOW / HIDE PASSWORD
    ================================================== */

    function setupPasswordToggle(
        buttonId,
        inputId
    ) {

        const button =
            document.getElementById(buttonId);

        const input =
            document.getElementById(inputId);


        if (!button || !input) {
            return;
        }


        button.addEventListener(
            'click',
            function () {

                if (
                    input.type ===
                    'password'
                ) {

                    input.type =
                        'text';

                    button.textContent =
                        '🙈';

                    button.setAttribute(
                        'aria-label',
                        'Hide password'
                    );

                    button.setAttribute(
                        'title',
                        'Hide password'
                    );

                } else {

                    input.type =
                        'password';

                    button.textContent =
                        '👁';

                    button.setAttribute(
                        'aria-label',
                        'Show password'
                    );

                    button.setAttribute(
                        'title',
                        'Show password'
                    );

                }

            }
        );

    }


    setupPasswordToggle(
        'toggleNewPassword',
        'newPass'
    );

    setupPasswordToggle(
        'toggleConfirmNewPassword',
        'confirmNewPass'
    );


    /* ==================================================
       FORM VALIDATION
    ================================================== */

    const profileForm =
        document.getElementById(
            'profileForm'
        );


    if (profileForm) {

        profileForm.addEventListener(
            'submit',
            function (event) {

                /* Phone validation */
                if (
                    phone &&
                    phone.value &&
                    !/^[0-9]{11}$/.test(
                        phone.value
                    )
                ) {

                    event.preventDefault();

                    showAppNotice(
                        'Phone number must contain exactly 11 digits.'
                    ).then(function () {
                        phone.focus();
                    });

                    return;
                }


                /* New password validation */
                const newPassValue =
                    newPassword
                        ? newPassword.value
                        : '';


                const confirmPassValue =
                    confirmNewPassword
                        ? confirmNewPassword.value
                        : '';


                if (newPassValue) {

                    const strongPassword =
                        newPassValue.length >= 8 &&
                        /[A-Z]/.test(newPassValue) &&
                        /[a-z]/.test(newPassValue) &&
                        /[0-9]/.test(newPassValue) &&
                        /[^A-Za-z0-9]/.test(newPassValue);


                    if (!strongPassword) {

                        event.preventDefault();

                        showAppNotice(
                            'New password must contain at least 8 characters, including an uppercase letter, lowercase letter, number, and special character.'
                        ).then(function () {
                            newPassword.focus();
                        });

                        return;
                    }


                    if (
                        newPassValue !==
                        confirmPassValue
                    ) {

                        event.preventDefault();

                        showAppNotice(
                            'The new passwords do not match.'
                        ).then(function () {
                            confirmNewPassword.focus();
                        });

                        return;
                    }

                }

            }
        );

    }


    /* ==================================================
       ADDRESS + CITY + BARANGAY + MAP
    ================================================== */

    const mapElement = document.getElementById('profileMap');
    const latInput = document.getElementById('profile_lat');
    const lngInput = document.getElementById('profile_lng');
    const locationButton = document.getElementById('useCurrentLocation');
    const locationStatus = document.getElementById('locationStatus');

    const addressInput = document.getElementById('address_line');
    const citySelect = document.getElementById('city');
    const barangaySelect = document.getElementById('barangay');
    const provinceInput = document.getElementById('province');
    const postalInput = document.getElementById('postal_code');

    /* Default location for brand-new users: Jasaan, Misamis Oriental. */
    const DEFAULT_LOCATION = {
        lat: 8.650403,
        lng: 124.754709,
        zoom: 14,
        city: 'Jasaan',
        postal: '9003'
    };

    const CITY_DATA = {
        Tagoloan: {
            postal: '9001',
            lat: 8.5394,
            lng: 124.7542,
            barangays: [
                'Baluarte', 'Casinglot', 'Gracia', 'Mohon', 'Natumolan',
                'Poblacion', 'Rosario', 'Santa Ana', 'Santa Cruz', 'Sugbongcogon'
            ]
        },
        Villanueva: {
            postal: '9002',
            lat: 8.5880,
            lng: 124.7757,
            barangays: [
                'Balacanas', 'Dayawan', 'Katipunan', 'Kimaya', 'Poblacion 1',
                'San Martin', 'Tambobong', 'Imelda', 'Looc', 'Poblacion 2', 'Poblacion 3'
            ]
        },
        Jasaan: {
            postal: '9003',
            lat: 8.650403,
            lng: 124.754709,
            barangays: [
                'Aplaya', 'Bobontugan', 'Corrales', 'Danao', 'Ignacio S. Cruz',
                'Jampason', 'Kimaya', 'Lower Jasaan', 'Luz Banzon', 'Natubo',
                'San Antonio', 'San Isidro', 'San Nicolas', 'Solana', 'Upper Jasaan'
            ]
        },
        Balingasag: {
            postal: '9005',
            lat: 8.7440,
            lng: 124.7750,
            barangays: [
                'Balagnan', 'Baliwagan', 'San Francisco', 'Binitinan', 'Blanco',
                'Calawag', 'Camuayan', 'Cogon', 'Dansuli', 'Dumarait', 'Hermano',
                'Kibanban', 'Linabu', 'Linggangao', 'Mambayaan', 'Mandangoa',
                'Napaliran', 'Barangay 1', 'Barangay 2', 'Barangay 3', 'Barangay 4',
                'Barangay 5', 'Barangay 6', 'Quezon', 'Rosario', 'Samay', 'San Isidro',
                'San Juan', 'Talusan', 'Waterfall'
            ]
        },
        Lagonglong: {
            postal: '9006',
            lat: 8.8085,
            lng: 124.7890,
            barangays: [
                'Banglay', 'Dampil', 'Gaston', 'Kabulawan', 'Kauswagan',
                'Lumbo', 'Manaol', 'Poblacion', 'Tabok', 'Umagos'
            ]
        },
        Salay: {
            postal: '9007',
            lat: 8.8585,
            lng: 125.0000,
            barangays: [
                'Alipuaton', 'Ampenican', 'Bunal', 'Casulog', 'Dinagsaan',
                'Guinalaban', 'Ili-ilihon', 'Inobulan', 'Looc', 'Matampa',
                'Membuli', 'Poblacion', 'Salagsag', 'Salay River I',
                'Salay River II', 'Saray', 'Tinagaan', 'Yungod'
            ]
        }
    };

    let profileMap = null;
    let profileMarker = null;
    let addressTimer = null;
    let geocodingInProgress = false;

    function setStatus(message, good) {
        if (!locationStatus) return;
        locationStatus.textContent = message || '';
        locationStatus.style.color = good ? '#4f9d69' : '#8c7e86';
    }

    function setCoordinates(lat, lng, message) {
        if (latInput) latInput.value = Number(lat).toFixed(7);
        if (lngInput) lngInput.value = Number(lng).toFixed(7);

        if (profileMap) {
            profileMap.setView([Number(lat), Number(lng)], 16, { animate: true });

            if (!profileMarker) {
                profileMarker = L.marker([Number(lat), Number(lng)], {
                    draggable: true
                }).addTo(profileMap);

                profileMarker.on('dragend', function () {
                    const pos = profileMarker.getLatLng();
                    if (latInput) latInput.value = pos.lat.toFixed(7);
                    if (lngInput) lngInput.value = pos.lng.toFixed(7);
                    setStatus('Pin updated. Drag the pin for exact placement.', true);
                });
            } else {
                profileMarker.setLatLng([Number(lat), Number(lng)]);
            }
        }

        if (message) setStatus(message, true);
    }

    function populateBarangays(city, selectedBarangay) {
        if (!barangaySelect) return;

        const data = CITY_DATA[city];
        barangaySelect.innerHTML = '';

        if (!data) {
            barangaySelect.disabled = true;
            const option = document.createElement('option');
            option.value = '';
            option.textContent = 'Select city first';
            barangaySelect.appendChild(option);
            return;
        }

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = 'Select barangay';
        barangaySelect.appendChild(placeholder);

        data.barangays.forEach(function (name) {
            const option = document.createElement('option');
            option.value = name;
            option.textContent = name;
            if (selectedBarangay && selectedBarangay === name) {
                option.selected = true;
            }
            barangaySelect.appendChild(option);
        });

        barangaySelect.disabled = false;
    }

    function updatePostalCode() {
        if (!citySelect || !postalInput) return;
        const data = CITY_DATA[citySelect.value];
        postalInput.value = data ? data.postal : '';
    }

    function getFullAddress() {
        const street = addressInput ? addressInput.value.trim() : '';
        const barangay = barangaySelect ? barangaySelect.value.trim() : '';
        const city = citySelect ? citySelect.value.trim() : '';
        const province = provinceInput ? provinceInput.value.trim() : 'Misamis Oriental';
        const postal = postalInput ? postalInput.value.trim() : '';

        return [street, barangay, city, province, postal, 'Philippines']
            .filter(Boolean)
            .join(', ');
    }

    function moveToCity(city) {
        const data = CITY_DATA[city];
        if (!data || !profileMap) return;
        setCoordinates(data.lat, data.lng, city + ', Misamis Oriental selected.');
    }

    async function geocodeAddress() {
        const street = addressInput ? addressInput.value.trim() : '';
        const barangay = barangaySelect ? barangaySelect.value.trim() : '';
        const city = citySelect ? citySelect.value.trim() : '';

        if (!city || !barangay) return;

        /* Do not search the public geocoder for an empty street. */
        if (!street) {
            moveToCity(city);
            return;
        }

        const query = getFullAddress();
        if (!query || geocodingInProgress) return;

        geocodingInProgress = true;
        setStatus('Finding address on the map...', false);

        try {
            const params = new URLSearchParams({
                q: query,
                format: 'json',
                limit: '1',
                countrycodes: 'ph',
                addressdetails: '1'
            });

            const response = await fetch(
                'https://nominatim.openstreetmap.org/search?' + params.toString(),
                {
                    headers: {
                        'Accept': 'application/json'
                    }
                }
            );

            if (!response.ok) throw new Error('Geocoding request failed.');

            const results = await response.json();

            if (results.length) {
                setCoordinates(
                    Number(results[0].lat),
                    Number(results[0].lon),
                    'Address found. Drag the pin if you need to adjust it.'
                );
            } else {
                moveToCity(city);
                setStatus('Address not found exactly. The pin was placed at the selected city.', false);
            }
        } catch (error) {
            console.warn('Address geocoding error:', error);
            moveToCity(city);
            setStatus('Could not search the street automatically. You can drag the pin manually.', false);
        } finally {
            geocodingInProgress = false;
        }
    }

    function scheduleAddressSearch(delay) {
        clearTimeout(addressTimer);
        addressTimer = setTimeout(geocodeAddress, delay || 900);
    }

    function loadLeaflet(callback) {
        if (window.L) {
            callback();
            return;
        }

        const css = document.createElement('link');
        css.rel = 'stylesheet';
        css.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
        document.head.appendChild(css);

        const script = document.createElement('script');
        script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        script.onload = callback;
        script.onerror = function () {
            const loading = mapElement && mapElement.querySelector('.map-loading');
            if (loading) loading.textContent = 'Map service is not available.';
        };
        document.head.appendChild(script);
    }

    function startProfileMap() {
        if (!mapElement) return;

        loadLeaflet(function () {
            if (!profileMap) {
                profileMap = L.map(mapElement).setView(
                    [DEFAULT_LOCATION.lat, DEFAULT_LOCATION.lng],
                    DEFAULT_LOCATION.zoom
                );

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(profileMap);
            }

            const savedLat = parseFloat(latInput ? latInput.value : '');
            const savedLng = parseFloat(lngInput ? lngInput.value : '');
            const savedCity = citySelect ? citySelect.value : '';
            const savedBarangay = barangaySelect ? barangaySelect.value : '';

            if (savedCity && CITY_DATA[savedCity]) {
                populateBarangays(savedCity, savedBarangay);
                updatePostalCode();
            } else if (!savedLat || !savedLng) {
                /* Brand-new user: always start in Jasaan. */
                citySelect.value = DEFAULT_LOCATION.city;
                populateBarangays(DEFAULT_LOCATION.city, '');
                updatePostalCode();
            }

            if (Number.isFinite(savedLat) && Number.isFinite(savedLng)) {
                setCoordinates(savedLat, savedLng, 'Saved delivery location loaded.');
            } else {
                setCoordinates(
                    DEFAULT_LOCATION.lat,
                    DEFAULT_LOCATION.lng,
                    'New users start in Jasaan, Misamis Oriental. Select your barangay or enter your street.'
                );
            }

            setTimeout(function () {
                profileMap.invalidateSize();
            }, 150);
        });
    }

    if (citySelect) {
        citySelect.addEventListener('change', function () {
            const city = this.value;
            populateBarangays(city, '');
            updatePostalCode();

            if (city) {
                moveToCity(city);
                setStatus(city + ' selected. Now select your barangay.', true);
            }
        });
    }

    if (barangaySelect) {
        barangaySelect.addEventListener('change', function () {
            const city = citySelect ? citySelect.value : '';
            if (!city || !this.value) return;

            /* Move immediately to the selected barangay/city, then refine with the street. */
            setStatus('Barangay selected. Updating map...', false);
            scheduleAddressSearch(250);
        });
    }

    if (addressInput) {
        addressInput.addEventListener('input', function () {
            if (!citySelect || !citySelect.value || !barangaySelect || !barangaySelect.value) return;
            scheduleAddressSearch(900);
        });

        addressInput.addEventListener('blur', function () {
            if (!citySelect || !citySelect.value || !barangaySelect || !barangaySelect.value) return;
            scheduleAddressSearch(250);
        });
    }

    if (locationButton) {
        locationButton.addEventListener('click', function () {
            if (!navigator.geolocation) {
                showAppNotice('Your browser does not support location services.');
                return;
            }

            locationButton.disabled = true;
            locationButton.textContent = 'Getting location...';

            navigator.geolocation.getCurrentPosition(
                function (position) {
                    setCoordinates(
                        position.coords.latitude,
                        position.coords.longitude,
                        'Current location pinned. Drag the pin for the exact delivery point.'
                    );

                    locationButton.disabled = false;
                    locationButton.textContent = 'Use my current location';
                },
                function (error) {
                    console.warn('Location error:', error);
                    locationButton.disabled = false;
                    locationButton.textContent = 'Use my current location';
                    setStatus('Location permission was not granted.', false);
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                }
            );
        });
    }

    /* Initialize the dependent dropdowns before the map. */
    if (citySelect) {
        const initialCity = citySelect.value;
        const initialBarangay = <?= json_encode($me['barangay'] ?? '') ?>;

        if (initialCity && CITY_DATA[initialCity]) {
            populateBarangays(initialCity, initialBarangay);
            updatePostalCode();
        } else if (!latInput.value && !lngInput.value) {
            citySelect.value = DEFAULT_LOCATION.city;
            populateBarangays(DEFAULT_LOCATION.city, '');
            updatePostalCode();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', startProfileMap);
    } else {
        startProfileMap();
    }

})();

</script>


<?php

require 'footer.php';

?>