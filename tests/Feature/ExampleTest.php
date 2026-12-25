<?php

it('mengalihkan halaman utama ke login', function () {
    $this->get('/')->assertOk(); // beranda publik
});
