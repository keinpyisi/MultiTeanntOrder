import Alpine from 'alpinejs';
import sidebarData from './components/sidebar-data';
import master_users_index from './master/users/index'; // add more as needed
import master_categories_index from './master/category/index';
import master_auths_index from './master/auths/index';
import master_store_groups_index from './master/stores/groups/index';
import master_store_areas_index from './master/stores/areas/index';
import master_depts_index from './master/dept/index';
import master_stores_index from './master/stores/index';
import master_suppliers_index from './master/suppliers/index';
import master_supplier_store_groups_index from './master/supplier_store_groups/index';
import master_deliveries_index from './master/delivery/index';
import master_papers_index from './master/paper/index';
import master_statuses_index from './master/status/index';
import master_product_statuses_index from './master/status/product_index'; // Product status index
import master_deliveries_time_index from './master/delivery/time/index'; // Delivery time index
import master_expense_categories_index from './master/category/expense/index'; // Expense categories index
import master_posting_index from './master/posting_area';
import master_tenants_index from './tenant/index'; // Tenants index
import master_products_index from './master/product/index';
import master_images_index from './master/image/index';
import master_templates from './master/template/index';
import multiSelectDropdown from './components/dropdown.js';
import order_index from './orders/index';
import order_details from './orders/detail';
import order_list from './orders/list'; // Import the new order list component
import master_announcements_index from './master/announcement/index';
import home_list from './home/index';
import chartComponent from './home/chart';
import focus from '@alpinejs/focus';
import collapse from '@alpinejs/collapse';
import adminUsers from '../admins/users/index.js';
import AdminTenantsPage from '../admins/index.js';
import AdminTenantUsers from '../admins/show.js';
import AdmincreateTenantForm from '../admins/create';
import AdminMaintenance from '../admins/maitenance/index.js';
import AdminLogsPage from '../admins/logs.js';
import FileManagerPage from '../admins/file_manager.js';
import HealthGraphs from '../admins/health_graphs.js';
import forms_index from './master/dynamic_form/index.js';
import dynamic_form_tabs from './order_request/create.js';
import dynamic_form_data_list from './order_request/index.js';
import product_expenses from './expense/supplier_index.js';
import expense_dashboard, { init as expenseDashboardInit } from './expense/index.js';
import { registerAlpineTax } from '../utils/tax.js';
// ─── Global Assignments ─────────────────────────────────────────────────────
window.Alpine = Alpine;
registerAlpineTax(Alpine);
// ─── Alpine.js Setup ────────────────────────────────────────────────────────
//Client Side Alphine
Alpine.data('sidebarData', sidebarData);
Alpine.data('master_users_index', master_users_index);
Alpine.data('master_categories_index', master_categories_index);
Alpine.data('master_auths_index', master_auths_index);
Alpine.data('master_store_groups_index', master_store_groups_index);
Alpine.data('master_store_areas_index', master_store_areas_index);
Alpine.data('master_depts_index', master_depts_index);
Alpine.data('master_deliveries_index', master_deliveries_index);
Alpine.data('master_stores_index', master_stores_index);
Alpine.data('master_suppliers_index', master_suppliers_index);
Alpine.data('master_supplier_store_groups_index', master_supplier_store_groups_index);
Alpine.data('master_papers_index', master_papers_index);
Alpine.data('master_statuses_index', master_statuses_index);
Alpine.data('master_product_statuses_index', master_product_statuses_index); // Product status index
Alpine.data('master_deliveries_time_index', master_deliveries_time_index); // Delivery time index
Alpine.data('master_expense_categories_index', master_expense_categories_index); // Expense categories index
Alpine.data('master_posting_index', master_posting_index);
Alpine.data('master_tenants_index', master_tenants_index); // Tenants index
Alpine.data('master_products_index', master_products_index); // Tenants index
Alpine.data('master_images_index', master_images_index);
Alpine.data('order_index', order_index);
Alpine.data('order_details', order_details);
Alpine.data('order_list', order_list);
Alpine.data('home_list', home_list);
Alpine.data('forms_index', forms_index);
Alpine.data('dynamic_form_tabs', dynamic_form_tabs);
Alpine.data('dynamic_form_data_list', dynamic_form_data_list);
Alpine.data('master_announcements_index', master_announcements_index);
Alpine.data('expense_dashboard', expense_dashboard);
Alpine.data('product_expenses', product_expenses);
//Admin Side Alphine
Alpine.data('adminUsers', adminUsers);
Alpine.data('AdminTenantsPage', AdminTenantsPage);
Alpine.data('AdminTenantUsers', AdminTenantUsers);
Alpine.data('AdmincreateTenantForm', AdmincreateTenantForm);
Alpine.data('AdminMaintenance', AdminMaintenance);
Alpine.data('AdminLogsPage', AdminLogsPage);
Alpine.data('FileManagerPage', FileManagerPage);
Alpine.data('HealthGraphs', HealthGraphs);
//Settings
Alpine.data('chartComponent', chartComponent);
Alpine.data('master_templates', master_templates);
Alpine.data('multiSelectDropdown', multiSelectDropdown);
// ─── Alpine Store ───────────────────────────────────────────────────────────
// This store can be used to manage global state across your application.
// For example, you can use it to manage the sidebar state.
// You can access it in your components using `Alpine.store('app')`.
Alpine.store('global', {
  get_table(obj, path, fallback = '') {
    return (
      path.split('.').reduce((acc, key) => {
        if (acc && typeof acc === 'object') {
          return acc[key.replace(/\[(\d+)\]/, '$1')];
        }
        return undefined;
      }, obj) ?? fallback
    );
  },
});
Alpine.store('app', {
  sidebarExpanded: false,
});
Alpine.store('loading', {
  active: false,
  message: '',
  progress: 0,
  showProgress: false,
});
/** Used by order list page so download list modal and button share the same state (avoids scope issues). */
Alpine.store('downloadListOpen', false);
Alpine.plugin(focus);
document.addEventListener('alpine:init', () => {
  const orig = Alpine.evaluateLater;
  Alpine.evaluateLater = (el, expression) => {
    // Log everything to spot malformed expressions
    console.debug('[Alpine expr]', expression, el);

    let runner;
    try {
      runner = orig(el, expression);
    } catch (e) {
      console.error('[Alpine compile error]', expression, el, e);
      throw e;
    }

    return (scope, ...args) => {
      try {
        return runner(scope, ...args);
      } catch (e) {
        console.error('[Alpine runtime error]', expression, el, e);
        throw e;
      }
    };
  };
  Alpine.store('sidebar', {
    expanded: localStorage.getItem('sidebar-expanded') === 'true',
    toggle() {
      this.expanded = !this.expanded;
      localStorage.setItem('sidebar-expanded', this.expanded);
    },
  });
});
Alpine.plugin(collapse);
Alpine.start();
//console.log('Alpine', Alpine.version);
