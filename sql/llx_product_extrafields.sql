if (select count(*) from information_schema.columns where table_schema = 'dolibarr' and table_name='llxxa_product_extrafields' and column_name = 'UOM')
begin
ALTER TABLE llx_product_extrafields ADD column uom VARCHAR(255)
end
