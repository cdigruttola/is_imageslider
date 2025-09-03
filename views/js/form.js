$(document).ready(function () {
    window.prestashop.component.initComponents(
        [
            'MultistoreConfigField',
            'Grid',
        ],
    );

    const imageSliderGrid = new window.prestashop.component.Grid('is_imageslider');

    imageSliderGrid.addExtension(new prestashop.component.GridExtensions.AsyncToggleColumnExtension());
    imageSliderGrid.addExtension(new window.prestashop.component.GridExtensions.SortingExtension());
    imageSliderGrid.addExtension(new window.prestashop.component.GridExtensions.PositionExtension(imageSliderGrid));
    imageSliderGrid.addExtension(new window.prestashop.component.GridExtensions.SubmitRowActionExtension());
    imageSliderGrid.addExtension(new window.prestashop.component.GridExtensions.ExportToSqlManagerExtension());
    imageSliderGrid.addExtension(new window.prestashop.component.GridExtensions.ReloadListExtension());
});
