// resources/js/tenants/orders/default.js
import '../bootstrap';
import createOrderListRules from './order-list-rules';

// Config injected by Blade into window.*
const cfg = {
  isSuperRole: !!window.isSuperRole,
  invoiceUrlTemplate: window.invoiceUrlTemplate,
  rejectStatusIds: window.rejectStatusIds,
  hqApprovedStatusId: window.hqApprovedStatusId,
  supplierApprovedStatusId: window.supplierApprovedStatusId,
  supplierIds: window.supplierIds,
  currentUserId: window.currentUserId,
  maxSupplierApprovals: window.maxSupplierApprovals,
  maxHqApprovals: window.maxHqApprovals,
  hqStoreScopeIds: window.hqStoreScopeIds,
  categoriesWithRequestForm: window.categoriesWithRequestForm,
  categoriesWithInvoice: window.categoriesWithInvoice,
};

const rules = createOrderListRules(cfg);

// keep compatibility with your Blade showIf
window.OrderListRules = rules;

// you can export if needed by Alpine/page script
export default rules;
