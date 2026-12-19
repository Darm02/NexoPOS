import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const read = path => readFileSync( new URL( `../../resources/ts/${path}`, import.meta.url ), 'utf8' );

const options = read( 'popups/ns-pos-cash-registers-options-popup.vue' );
const headerButton = read( 'pages/dashboard/pos/header-buttons/ns-pos-registers-button.vue' );

const method = ( from, to ) => options.slice( options.indexOf( `async ${from}(` ), options.indexOf( `async ${to}(` ) );

test( 'the POS is reset when the register is closed', () => {
    assert.match( method( 'closeCashRegister', 'cashIn' ), /button: 'close_register'/ );
    assert.match( headerButton, /response\.button === 'close_register'[\s\S]*?POS\.reset\(\)/ );
} );

test( 'cash in and cash out keep the current cart', () => {
    assert.match( method( 'cashIn', 'cashOut' ), /button: 'cash_in'/ );
    assert.match( method( 'cashOut', 'historyPopup' ), /button: 'cash_out'/ );
} );
