# Dish photo review rules (trip planner pictures)

These rows are kind `dish`: local foods that have no checked photo yet. The picture is used on the
trip planner's cards to show what the dish looks like. It is NOT used on the town guides, so the
photo does not have to be taken in that town or province.

Read PHOTO_REVIEW.md first for the sheet layout and output format. Then use these rules instead of
its food rules:

- Pick the ONE candidate that clearly shows THAT dish or food: the same dish, made the same way
  (grilled bangus is grilled milkfish, not raw fish at a market; suman is the wrapped rice cake, not
  a rice field). A photo from anywhere in the Philippines, or with no location, is fine.
- A foreign dish with the same name is wrong when it looks different (Spanish caracolada for
  ginataang kuhol, Thai mango sticky rice for puto maya, a Tex-Mex empanada for an Ilocos empanada).
  A foreign photo of the same food is fine when it looks the same (oysters, lanzones, mangoes, fried
  fish).
- A named local product with a distinctive look in the description (its shape, wrapping or colour)
  must match that look. A generic version that looks different is `none`.
- A row that groups foods ("crabs and prawns", "upland fruit") may use a photo of one of them.
- Wrong in every case: packaging or a brand logo as the main subject, menus and signs, restaurant
  fronts without the food, people posing, very dark or blurry photos, watermarks or printed
  signatures, a tiny subject, a different food.
- If unsure, answer `none`. A card without a picture is hidden, which is better than a wrong one.

Output: the same JSON array as PHOTO_REVIEW.md, one entry per row, written to the path you were given.
