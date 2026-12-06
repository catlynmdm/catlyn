import { bootstrap } from '../bootstrap';

export const canBulkEdit = () => bootstrap.user.admin || !!bootstrap.user.permissions.vezo_pim_bulk_edit;
export const canExport = () => bootstrap.user.admin || !!bootstrap.user.permissions.vezo_pim_export;
