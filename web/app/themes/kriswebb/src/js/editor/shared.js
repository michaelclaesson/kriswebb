/**
 * Small helpers shared by the parts of the editor.
 */

/** Size of the WordPress controls. */
export const SIZE = { __next40pxDefaultSize: true };

/** Added to the address of a new page so that it opens in editing mode. */
export const EDIT_HASH = 'kriswebb-edit';

/** Items form a tree (a columns module has columns, a column has cards). A path of indexes names one. */
export const keyOf = ( path ) => path.join( '.' );

export function findItem( items, key ) {
	for ( const item of items ) {
		if ( keyOf( item.path ) === key ) {
			return item;
		}
		const found = item.children ? findItem( item.children, key ) : null;
		if ( found ) {
			return found;
		}
	}
	return null;
}
