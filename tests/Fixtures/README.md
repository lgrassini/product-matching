# Fixtures

Real rows copied unchanged from the sample files, with the original header. Each row is here for a case the matching must handle.

Private products (`private_products.csv`, store 77210):

- Merrell MOAB 3 GTX, size 47: its EAN is shared by every size of the family in store 28349.
- Baouw energy purée: the same EAN in three public stores.
- Three Michelin Protek Max tyres: their public products are all inactive.
- Harbinger gloves, size XL: the same brand in store 28843, with other EANs.
- SELECT football shorts: an EAN padded from the product reference (`EAN_FROM_REF`).
- On CloudRunner 3, size 40: `Active` is 0, so it is never matched.

Public products (`public_products.csv`):

- Merrell MOAB 3 Gore-Tex, sizes 41.5, 46.5 and 47 (store 28349): one inferred EAN (`EAN_DEDUCTED`) for all three sizes. Sizes 41.5 and 46.5 conflict on size. Size 47 is only a suggestion: the EAN is inferred and the titles share too few words for a connection.
- Baouw purée (stores 28349, 28843 and 28510): the same explicit EAN. Store 28349 has broken text encoding.
- Michelin Protek Max, three sizes (store 28843): `Active` is 0, so never candidates.
- Two Harbinger gloves (store 28843): same brand, different EANs, so a GTIN conflict.
- Merrell All Out Crush 2 (store 28349): an `EAN_INVALID` value that is not a number.
- Two Buff neck warmers (store 28349): two different products sharing one EAN, each with a second GTIN key.
