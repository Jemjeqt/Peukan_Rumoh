import 'package:file_picker/file_picker.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:material_ui/material_ui.dart';

import '../cubits/produk_cubit.dart';
import '../cubits/produk_state.dart';
import '../models/produk.dart';
import '../models/upload_file.dart';
import '../utils/helpers.dart';
import '../widgets/app_card.dart';
import '../widgets/app_text_field.dart';
import '../widgets/pill_button.dart';
import '../widgets/produk_image.dart';

/// Tambah produk (produk == null) atau ubah produk.
class ProdukFormPage extends StatefulWidget {
  final Produk? produk;

  const ProdukFormPage({super.key, this.produk});

  @override
  State<ProdukFormPage> createState() => _ProdukFormPageState();
}

class _ProdukFormPageState extends State<ProdukFormPage> {
  final _formKey = GlobalKey<FormState>();
  late final _name = TextEditingController(text: widget.produk?.name);
  late final _description = TextEditingController(
    text: widget.produk?.description,
  );
  late final _price = TextEditingController(
    text: widget.produk == null ? '' : widget.produk!.price.toStringAsFixed(0),
  );
  late final _stock = TextEditingController(
    text: widget.produk?.stock.toString(),
  );

  String? _category;
  late bool _isActive = widget.produk?.isActive ?? true;
  UploadFile? _image;

  bool get _isEdit => widget.produk != null;

  @override
  void initState() {
    super.initState();
    _category = widget.produk?.category;
    context.read<ProdukCubit>().loadKategoriForm();
  }

  @override
  void dispose() {
    _name.dispose();
    _description.dispose();
    _price.dispose();
    _stock.dispose();
    super.dispose();
  }

  Future<void> _pickImage() async {
    final picked = await FilePicker.pickFile(
      type: FileType.custom,
      allowedExtensions: formatGambarProduk,
    );
    if (picked == null) return;

    final extension = picked.name.split('.').last.toLowerCase();
    if (!formatGambarProduk.contains(extension)) {
      showMessage('Gambar harus berformat JPG, PNG, atau GIF', isError: true);
      return;
    }

    final bytes = await picked.readAsBytes();
    if (bytes.length > maxGambarProduk) {
      showMessage('Ukuran gambar maksimal 10 MB', isError: true);
      return;
    }

    setState(() => _image = UploadFile(name: picked.name, bytes: bytes));
  }

  String? _required(String? value, {int? max}) {
    if (value == null || value.trim().isEmpty) return 'Wajib diisi';
    if (max != null && value.length > max) return 'Maksimal $max karakter';
    return null;
  }

  String? _priceRule(String? value) {
    final error = _required(value);
    if (error != null) return error;
    final price = double.tryParse(value!.trim().replaceAll(',', '.'));
    if (price == null) return 'Harus berupa angka';
    if (price < 0 || price > 99999999.99) return 'Harga 0 sampai 99.999.999,99';
    return null;
  }

  String? _stockRule(String? value) {
    final error = _required(value);
    if (error != null) return error;
    final stock = int.tryParse(value!.trim());
    if (stock == null) return 'Harus bilangan bulat';
    if (stock < 0 || stock > 1000000) return 'Stok 0 sampai 1.000.000';
    return null;
  }

  Future<void> _save() async {
    if (!_formKey.currentState!.validate()) return;

    final fields = <String, dynamic>{
      'name': _name.text.trim(),
      'description': _description.text.trim(),
      'price': double.parse(_price.text.trim().replaceAll(',', '.')),
      'stock': int.parse(_stock.text.trim()),
      'category': _category,
      'is_active': _isActive,
      if (_isEdit) 'stock_awal': widget.produk!.stock,
    };

    final cubit = context.read<ProdukCubit>();
    final ok = _isEdit
        ? await cubit.updateProduk(widget.produk!.id, fields, _image)
        : await cubit.createProduk(fields, _image);
    if (ok && mounted) Navigator.of(context).pop();
  }

  @override
  Widget build(BuildContext context) {
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;

    return Scaffold(
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        elevation: 0,
        title: Text(
          _isEdit ? 'Ubah produk' : 'Tambah produk',
          style: const TextStyle(fontWeight: FontWeight.w800),
        ),
      ),
      body: BlocBuilder<ProdukCubit, ProdukState>(
        builder: (context, state) {
          final categories = {...state.formCategories, ?_category}.toList();

          return SingleChildScrollView(
            padding: const EdgeInsets.fromLTRB(24, 8, 24, 32),
            child: Form(
              key: _formKey,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  AppTextField(
                    controller: _name,
                    label: 'Nama produk',
                    validator: (v) => _required(v, max: 255),
                  ),
                  AppTextField(
                    controller: _description,
                    label: 'Deskripsi',
                    maxLines: 4,
                    validator: (v) => _required(v, max: 5000),
                  ),
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Expanded(
                        child: AppTextField(
                          controller: _price,
                          label: 'Harga (Rp)',
                          keyboardType: TextInputType.number,
                          validator: _priceRule,
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: AppTextField(
                          controller: _stock,
                          label: 'Stok',
                          keyboardType: TextInputType.number,
                          validator: _stockRule,
                        ),
                      ),
                    ],
                  ),
                  Padding(
                    padding: const EdgeInsets.only(left: 8, bottom: 6),
                    child: Text(
                      'Kategori',
                      style: TextStyle(
                        color: muted,
                        fontSize: 12.5,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                  DropdownButtonFormField<String>(
                    initialValue: _category,
                    items: [
                      for (final name in categories)
                        DropdownMenuItem(value: name, child: Text(name)),
                    ],
                    onChanged: (value) => setState(() => _category = value),
                    validator: (v) => v == null ? 'Pilih kategori' : null,
                  ),
                  const SizedBox(height: 18),
                  Padding(
                    padding: const EdgeInsets.only(left: 8, bottom: 6),
                    child: Text(
                      'Gambar (opsional)',
                      style: TextStyle(
                        color: muted,
                        fontSize: 12.5,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                  AppCard(
                    onTap: _pickImage,
                    child: Row(
                      children: [
                        if (_image != null)
                          ClipRRect(
                            borderRadius: BorderRadius.circular(14),
                            child: Image.memory(
                              _image!.bytes,
                              width: 56,
                              height: 56,
                              fit: BoxFit.cover,
                            ),
                          )
                        else
                          ProdukImage(url: widget.produk?.imageUrl, size: 56),
                        const SizedBox(width: 14),
                        Expanded(
                          child: Text(
                            _image == null
                                ? 'Pilih gambar dari galeri'
                                : '${_image!.name} (${_image!.sizeText})',
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontWeight: FontWeight.w700),
                          ),
                        ),
                        const Icon(Icons.upload_outlined),
                      ],
                    ),
                  ),
                  const SizedBox(height: 12),
                  AppCard(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 18,
                      vertical: 4,
                    ),
                    child: SwitchListTile(
                      contentPadding: EdgeInsets.zero,
                      title: const Text(
                        'Tampilkan di toko',
                        style: TextStyle(fontWeight: FontWeight.w700),
                      ),
                      value: _isActive,
                      onChanged: (value) => setState(() => _isActive = value),
                    ),
                  ),
                  const SizedBox(height: 20),
                  PillButton(
                    label: 'Simpan',
                    isLoading: state.isSaving,
                    onPressed: _save,
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }
}
