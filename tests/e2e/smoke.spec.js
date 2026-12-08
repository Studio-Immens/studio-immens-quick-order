const { test, expect } = require( '@playwright/test' );

const TABLE = 'E2E Tavolo';

async function login( page ) {
	await page.goto( '/wp-login.php' );
	if ( await page.locator( '#user_login' ).count() ) {
		await page.fill( '#user_login', process.env.E2E_USER || 'admin' );
		await page.fill( '#user_pass', process.env.E2E_PASS || 'password' );
		await page.click( '#wp-submit' );
		await page.waitForLoadState( 'domcontentloaded' );
	}
}

async function openTables( page ) {
	await page.goto( '/gestione/?view=tables' );
	await expect( page.locator( `.fo_table_cell[data-table-name="${ TABLE }"]` ) ).toBeVisible();
}

function card( page ) {
	return page.locator( `.fo_table_cell[data-table-name="${ TABLE }"]` );
}

test( 'tavolo: ordine, occupato, libera, storico nascosto', async ( { page } ) => {
	await login( page );
	await openTables( page );

	await card( page ).click();

	await page.getByRole( 'button', { name: 'E2E Categoria', exact: true } ).click();
	await page.getByRole( 'button', { name: 'E2E Prodotto', exact: true } ).last().click();
	await expect( page.locator( '[fo_order_type="new_order"]:visible' ).last() ).toBeEnabled();

	await page.locator( '[fo_order_type="new_order"]:visible' ).last().click();

	await expect
		.poll( async () => card( page ).getAttribute( 'fotable_status' ) )
		.toBe( '1' );

	/* Ricarica: il footer del pannello deve ripartire dallo stato Occupato. */
	await openTables( page );
	await card( page ).click();
	await page.locator( '[onclick*="SIQO_table_ops_open"]:visible' ).first().click();
	await page.locator( '[data-siqo-table-ops] .fo_clear_table_button:visible' ).click( { force: true } );
	await page.locator( '.SIQO_confirm_container button' ).first().click();

	await expect
		.poll( async () => card( page ).getAttribute( 'fotable_status' ) )
		.toBe( '0' );

	const closeDrawer = page.locator( '.siqo-table-ops-close:visible' );
	if ( await closeDrawer.count() ) {
		await closeDrawer.first().click();
		await expect( page.locator( '[data-siqo-table-ops]' ) ).toBeHidden();
	}

	/* Ricarica per ripartire da tavolo libero, senza pannelli aperti. */
	await openTables( page );
	await card( page ).click();
	await page.locator( '[onclick*="SIQO_table_ops_open"]:visible' ).first().click();
	await expect( page.locator( '[data-siqo-ops-history]' ) ).toContainText( 'Tavolo libero' );
	await expect( page.locator( '[data-siqo-ops-history] .siqo-ops-history-row' ) ).toHaveCount( 0 );
} );

test( 'sedie: stepper nelle Operazioni', async ( { page } ) => {
	await login( page );
	await openTables( page );

	await card( page ).click();
	await page.locator( '[onclick*="SIQO_table_ops_open"]:visible' ).first().click();

	const value = page.locator( '[data-siqo-ops-seats-value]' );
	await expect( value ).toHaveText( '4' );

	await page.locator( '[data-siqo-ops-seats-inc]' ).click();
	await expect( value ).toHaveText( '5' );

	await page.locator( '[data-siqo-ops-seats-dec]' ).click();
	await expect( value ).toHaveText( '4' );
} );
