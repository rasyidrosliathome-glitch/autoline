<?php
function tow_rate():array{return p5rows('SELECT * FROM tow_rates WHERE rate_id=1')[0];}
function tow_charge(int $id):?array{return p5rows('SELECT * FROM tow_charges WHERE request_id=?',[$id])[0]??null;}
function tow_invoice_line(int $a):?array{return p5rows('SELECT * FROM tow_charges WHERE appointment_id=? FOR UPDATE',[$a])[0]??null;}
