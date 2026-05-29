// resources/js/your-path/tabs/homes.js
export default async function ({ $alpine, axios, Swal, tenant, sleep, progress, root }) {
  // ----- helpers / setup -----
  const http = axios || window.axios;
  const tn = tenant?.tenant_name || window.tenant?.tenant_name;
  const host = root || $alpine?.$root || document;

  // Ensure required fields exist on the shared Alpine state
  $alpine.loading ??= false;
  $alpine.form ??= {};
  $alpine.form.home_widget_list ??= [];
  $alpine.form.home_chart_list ??= [];
  $alpine.orderWidgetList ??= {}; // {0:'label',1:'label',...}
  $alpine.metrics ??= {}; // {0:'label',1:'label',...}
  $alpine.originalMetrics ??= []; // [{keys,label}, ...]

  // ========= WIDGETS (HOME) =========
  const getWidgets = async () => {
    // If already loaded, skip
    if ($alpine.orderWidgetList && Object.keys($alpine.orderWidgetList).length) return;
    const res = await http.get(`/api/backend/${tn}/widgets`);
    const list = res.data?.data ?? [];
    $alpine.orderWidgetList = list.reduce((acc, item, i) => ((acc[i] = item.label), acc), {});
  };

  const getSelectedWidget = async (type = 'HOME') => {
    const res = await http.get(`/api/backend/${tn}/widget`, { params: { widget_type: type } });
    const selectedLabels = res.data?.data ?? [];
    const indices = Object.entries($alpine.orderWidgetList)
      .filter(([, label]) => selectedLabels.includes(label))
      .map(([i]) => Number(i));
    if (type === 'HOME') $alpine.form.home_widget_list = indices;
  };

  const updateWidget = async (type = 'HOME') => {
    const fd = new FormData();
    fd.append('_method', 'PUT');
    fd.append('widget_type', type);

    const list = type === 'HOME' ? $alpine.form.home_widget_list || [] : $alpine.form.order_widget_list || [];
    list.map((i) => $alpine.orderWidgetList[i]).forEach((label) => fd.append('widget_name[]', label));

    await http.post(`/api/backend/${tn}/widgets/1`, fd);
    await Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_3a2bf37a'), 'success');
  };

  // ========= CHART METRICS (HOME) =========
  const getMetrics = async () => {
    // If already loaded, skip
    if ($alpine.originalMetrics?.length && Object.keys($alpine.metrics || {}).length) return;
    const res = await http.get(`/api/backend/${tn}/tenants/${tn}/metrics`);
    const data = res.data?.data || [];
    $alpine.originalMetrics = data;
    $alpine.metrics = data.reduce((acc, x, i) => ((acc[i] = x.label), acc), {});
  };

  const getSelectedMetrics = async () => {
    const res = await http.get(`/api/backend/${tn}/tenants/${tn}/selected_metric`);
    const selected = res.data?.data || [];
    $alpine.form.home_chart_list = selected
      .map((item) => ($alpine.originalMetrics || []).findIndex((orig) => orig.keys === item.keys))
      .filter((i) => i >= 0);
  };

  const updateChart = async () => {
    const fd = new FormData();
    fd.append('_method', 'PUT');
    ($alpine.form.home_chart_list || [])
      .map((i) => $alpine.metrics[i])
      .forEach((label) => fd.append('chart_name[]', label));

    await http.post(`/api/backend/${tn}/tenants/${tn}/metrics`, fd);
    await Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_d55bcefd'), 'success');
  };

  // ========= expose to Alpine / Blade =========
  $alpine.updateWidget = updateWidget; // Blade: on-click="updateWidget('HOME')"
  $alpine.updateChart = updateChart; // Blade: on-click="updateChart()"

  // ========= init: run widget chain and chart chain in parallel for faster load =========
  $alpine.loading = true;
  try {
    progress?.(10, window.langs('lang.label_a223c235'));

    const widgetChain = getWidgets().then(() => getSelectedWidget('HOME'));
    const chartChain = getMetrics().then(() => getSelectedMetrics());

    await Promise.all([widgetChain, chartChain]);

    progress?.(85, window.langs('lang.label_afe489f6'));
  } catch (e) {
    console.error('[tab:homes] init failed', e);
    Swal.fire(window.langs('lang.error_title'), window.langs('lang.label_e44519ed'), 'error');
  } finally {
    $alpine.loading = false;
  }

  // ========= (Optional) DOM event bindings — bind once =========
  $alpine._homesBoundOnce ??= false;
  if (!$alpine._homesBoundOnce && host?.addEventListener) {
    $alpine._homesBoundOnce = true;
    host.addEventListener('click', (e) => {
      const saveWidgetsBtn = e.target.closest?.('[data-home-widget-save]');
      if (saveWidgetsBtn) updateWidget('HOME');

      const saveChartsBtn = e.target.closest?.('[data-home-chart-save]');
      if (saveChartsBtn) updateChart();
    });
  }
}
