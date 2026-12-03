import os
import random
import json
import sqlite3

# Unsplash image URLs per category
CATEGORY_IMAGES = {
    1: [ # Fruits & Vegetables
        "https://images.unsplash.com/photo-1610832958506-aa56368176cf?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1518843875459-f738682238a6?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1540420773420-3366772f4999?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1566385101042-1a0aa0c1268c?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1597362925123-77861d3fbac7?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1571771894821-ce9b6c11b08e?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1528825871115-3581a5387919?auto=format&fit=crop&w=600&q=80"
    ],
    2: [ # Dairy Products
        "https://images.unsplash.com/photo-1550583724-b2692b85b150?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1628088062854-d1870b4553da?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1563636619-e9143da7973b?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1486297678162-eb2a19b0a32d?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1589985270826-4b7bb135bc9d?auto=format&fit=crop&w=600&q=80"
    ],
    3: [ # Bakery
        "https://images.unsplash.com/photo-1509440159596-0249088772ff?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1549931319-a545dcf3bc73?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1555507036-ab1f4038808a?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1586444248902-2f64eddc13df?auto=format&fit=crop&w=600&q=80"
    ],
    4: [ # Rice & Grains
        "https://images.unsplash.com/photo-1586201375761-83865001e31c?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1536304929831-ee1ca9d44906?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1574323347407-f5e1ad6d020b?auto=format&fit=crop&w=600&q=80"
    ],
    5: [ # Pulses & Lentils
        "https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1515543237350-b3eea1ec8082?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1585994191611-72ec40f8a8fa?auto=format&fit=crop&w=600&q=80"
    ],
    6: [ # Beverages
        "https://images.unsplash.com/photo-1622483767028-3f66f32aef97?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1544787219-7f47ccb76574?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1527661591475-527312dd65f5?auto=format&fit=crop&w=600&q=80"
    ],
    7: [ # Snacks
        "https://images.unsplash.com/photo-1566478989037-eec170784d0b?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1621939514649-280e2ee25f60?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1599490659213-e2b9527bd087?auto=format&fit=crop&w=600&q=80"
    ],
    8: [ # Biscuits
        "https://images.unsplash.com/photo-1558961363-fa8fdf82db35?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1499636136210-6f4ee915583e?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1590080875515-8a3a8dc5735e?auto=format&fit=crop&w=600&q=80"
    ],
    9: [ # Personal Care
        "https://images.unsplash.com/photo-1556228720-195a672e8a03?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1608248597261-e97f74b23610?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?auto=format&fit=crop&w=600&q=80"
    ],
    10: [ # Household Products
        "https://images.unsplash.com/photo-1583947215259-38e31be8751f?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?auto=format&fit=crop&w=600&q=80"
    ],
    11: [ # Frozen Foods
        "https://images.unsplash.com/photo-1563805042-7684c019e1cb?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1576107232684-1279f390859f?auto=format&fit=crop&w=600&q=80"
    ],
    12: [ # Spices & Masala
        "https://images.unsplash.com/photo-1596040033229-a9821ebd058d?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1615485290382-441e4d049cb5?auto=format&fit=crop&w=600&q=80"
    ],
    13: [ # Cooking Oils
        "https://images.unsplash.com/photo-1474979266404-7eaacbcd87c5?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1620706857370-e1b9770e8bb1?auto=format&fit=crop&w=600&q=80"
    ],
    14: [ # Cleaning Products
        "https://images.unsplash.com/photo-1585421514284-efb74c2b69ba?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1563453392212-326f5e854473?auto=format&fit=crop&w=600&q=80"
    ],
    15: [ # Baby Care
        "https://images.unsplash.com/photo-1515488042361-ee00e0ddd4e4?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?auto=format&fit=crop&w=600&q=80"
    ],
    16: [ # Pet Care
        "https://images.unsplash.com/photo-1583337130417-3346a1be7dee?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1568640347023-a616a30bc3bd?auto=format&fit=crop&w=600&q=80"
    ],
    17: [ # Breakfast & Instant Food
        "https://images.unsplash.com/photo-1525351484163-7529414344d8?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1612929633738-8fe44f7ec841?auto=format&fit=crop&w=600&q=80"
    ],
    18: [ # Sauces & Condiments
        "https://images.unsplash.com/photo-1614961908553-731e0f0653c3?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1607604276583-eef5d076aa5f?auto=format&fit=crop&w=600&q=80"
    ],
    19: [ # Organic & Gourmet
        "https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1608686207856-001b95cf60ca?auto=format&fit=crop&w=600&q=80"
    ],
    20: [ # Meat & Seafood
        "https://images.unsplash.com/photo-1607623814075-e51df1bdc82f?auto=format&fit=crop&w=600&q=80",
        "https://images.unsplash.com/photo-1519708227418-c8fd9a32b7a2?auto=format&fit=crop&w=600&q=80"
    ]
}

CATEGORIES = [
    (1, 'Fruits & Vegetables', 'fa-carrot', 'Fresh organic fruits, green leafy vegetables, and seasonal produce.'),
    (2, 'Dairy Products', 'fa-cheese', 'Fresh milk, butter, cheese, yogurt, paneer, and cream.'),
    (3, 'Bakery', 'fa-bread-slice', 'Freshly baked bread, buns, cakes, rolls, and pastries.'),
    (4, 'Rice & Grains', 'fa-bowl-rice', 'Basmati rice, brown rice, wheat, oats, quinoa, and millet.'),
    (5, 'Pulses & Lentils', 'fa-seedling', 'Toor dal, moong dal, chana dal, rajma, and lentils.'),
    (6, 'Beverages', 'fa-wine-bottle', 'Fruit juices, tea, coffee, energy drinks, and sodas.'),
    (7, 'Snacks', 'fa-cookie-bite', 'Potato chips, nuts, extruded snacks, and namkeen.'),
    (8, 'Biscuits & Cookies', 'fa-cookie', 'Cream biscuits, digestive cookies, rusks, and wafers.'),
    (9, 'Personal Care', 'fa-pump-soap', 'Soaps, shampoos, toothpaste, skin lotion, and grooming.'),
    (10, 'Household Products', 'fa-house-chimney-window', 'Detergents, dishwashing liquids, paper towels, and trash bags.'),
    (11, 'Frozen Foods', 'fa-snowflake', 'Frozen peas, french fries, ice cream, nuggets, and pizzas.'),
    (12, 'Spices & Masala', 'fa-pepper-hot', 'Turmeric, chili powder, cumin, coriander, and garam masala.'),
    (13, 'Cooking Oils & Ghee', 'fa-bottle-droplet', 'Sunflower oil, olive oil, mustard oil, and ghee.'),
    (14, 'Cleaning Products', 'fa-broom', 'Floor cleaners, surface sanitizers, sponges, and mops.'),
    (15, 'Baby Care', 'fa-baby', 'Diapers, baby wipes, baby lotion, formula, and baby food.'),
    (16, 'Pet Care', 'fa-dog', 'Dog food, cat food, pet shampoo, treats, and pet toys.'),
    (17, 'Breakfast & Instant Food', 'fa-bowl-food', 'Cereals, oats, instant noodles, pasta, and ready-to-eat meals.'),
    (18, 'Sauces & Condiments', 'fa-jar', 'Ketchup, mayonnaise, salad dressings, jams, and pickles.'),
    (19, 'Organic & Gourmet', 'fa-leaf', 'Organic dry fruits, specialty teas, gourmet cheeses, and imported items.'),
    (20, 'Meat & Seafood', 'fa-fish', 'Fresh chicken, mutton, fish, prawns, and eggs.')
]

# Generators for product items per category
CAT_PRODUCTS_DATA = {
    1: { # Fruits & Vegetables
        "brands": ["Organic Farm", "Himalayan Fresh", "Farm2Home", "Green Meadows", "Valley Fresh", "Nature's Pick"],
        "items": [
            ("Shimla Red Apples", "1kg", 180, "Produce & Fruits", "Basket 1"),
            ("Robusta Bananas", "1 Dozen", 60, "Produce & Fruits", "Basket 2"),
            ("Fresh Farm Potatoes", "2kg", 70, "Produce & Vegetables", "Bottom Bin 1"),
            ("Red Onions", "1kg", 45, "Produce & Vegetables", "Bottom Bin 2"),
            ("Hybrid Tomatoes", "1kg", 35, "Produce & Vegetables", "Bottom Bin 3"),
            ("Green Capsicum", "500g", 40, "Produce & Vegetables", "Rack A"),
            ("Organic Spinach Bunch", "250g", 25, "Produce & Greens", "Cool Rack 1"),
            ("Fresh Coriander Leaves", "100g", 15, "Produce & Greens", "Cool Rack 1"),
            ("Button Mushrooms Pack", "200g", 65, "Produce & Mushrooms", "Cool Rack 2"),
            ("California Sweet Oranges", "1kg", 140, "Produce & Fruits", "Basket 3"),
            ("Nagpur Mandarins", "1kg", 110, "Produce & Fruits", "Basket 3"),
            ("Seedless Black Grapes", "500g", 90, "Produce & Fruits", "Basket 4"),
            ("Green Kiwi Pack", "3 Pcs", 120, "Produce & Fruits", "Top Shelf"),
            ("Fresh Pomegranate", "1kg", 195, "Produce & Fruits", "Basket 5"),
            ("Alphonso Mangoes", "1kg", 350, "Produce & Fruits", "Featured Display"),
            ("Raw Papaya", "1kg", 50, "Produce & Fruits", "Basket 6"),
            ("Fresh Guava", "1kg", 80, "Produce & Fruits", "Basket 6"),
            ("Green Peas Pods", "500g", 65, "Produce & Vegetables", "Rack B"),
            ("Cauliflower Head", "1 Pc", 40, "Produce & Vegetables", "Rack B"),
            ("Cabbage Head", "1 Pc", 35, "Produce & Vegetables", "Rack B"),
            ("Broccoli Crown", "300g", 85, "Produce & Vegetables", "Rack C"),
            ("Baby Corn Pack", "200g", 55, "Produce & Vegetables", "Rack C"),
            ("Lady Finger (Bhindi)", "500g", 35, "Produce & Vegetables", "Rack D"),
            ("Bottle Gourd (Lauki)", "1 Pc", 30, "Produce & Vegetables", "Rack D"),
            ("Bitter Gourd (Karela)", "500g", 45, "Produce & Vegetables", "Rack D"),
            ("Cucumber Green", "1kg", 40, "Produce & Vegetables", "Rack E"),
            ("Carrots Orange", "1kg", 55, "Produce & Vegetables", "Rack E"),
            ("Beetroot Fresh", "500g", 30, "Produce & Vegetables", "Rack E"),
            ("Ginger Root", "250g", 40, "Produce & Spices", "Small Basket 1"),
            ("Garlic Bulbs", "250g", 60, "Produce & Spices", "Small Basket 2"),
            ("Green Chilies", "200g", 20, "Produce & Spices", "Small Basket 3"),
            ("Fresh Mint Leaves", "100g", 15, "Produce & Greens", "Cool Rack 1"),
            ("Sweet Potato", "1kg", 60, "Produce & Vegetables", "Bottom Bin 4"),
            ("Lemon Fresh", "6 Pcs", 30, "Produce & Fruits", "Small Basket 4"),
            ("Watermelon Whole", "1 Pc (3kg)", 120, "Produce & Fruits", "Large Pallet 1"),
            ("Muskmelon Yellow", "1 Pc (1.5kg)", 75, "Produce & Fruits", "Large Pallet 2"),
            ("Pineapple Whole", "1 Pc", 90, "Produce & Fruits", "Large Pallet 3"),
            ("Fresh Coconut", "1 Pc", 35, "Produce & Essentials", "Display Stand")
        ],
        "aisle": "Aisle 04"
    },
    2: { # Dairy Products
        "brands": ["Amul", "Mother Dairy", "Nandini", "Britannia", "Nestle", "Govardhan", "Milky Mist"],
        "items": [
            ("Fresh Toned Milk", "1L Pouch", 66, "Cold Storage & Dairy", "Middle Shelf"),
            ("Full Cream Milk", "1L Pouch", 72, "Cold Storage & Dairy", "Middle Shelf"),
            ("Double Toned Milk", "500ml", 31, "Cold Storage & Dairy", "Middle Shelf"),
            ("Salted Butter Block", "500g", 275, "Cold Storage & Dairy", "Top Shelf"),
            ("Unsalted Butter", "200g", 120, "Cold Storage & Dairy", "Top Shelf"),
            ("Fresh Paneer Block", "200g", 95, "Cold Storage & Dairy", "Middle Shelf"),
            ("Malai Paneer Cubes", "400g", 190, "Cold Storage & Dairy", "Middle Shelf"),
            ("Process Cheese Slices", "200g (10 Slices)", 145, "Cold Storage & Dairy", "Eye-Level Shelf"),
            ("Mozzarella Cheese Shredded", "200g", 175, "Cold Storage & Dairy", "Eye-Level Shelf"),
            ("Cheddar Cheese Block", "200g", 190, "Cold Storage & Dairy", "Eye-Level Shelf"),
            ("Fresh Dahi Curd Tub", "400g", 50, "Cold Storage & Dairy", "Bottom Shelf"),
            ("Mishti Doi Sweet Yogurt", "100g", 25, "Cold Storage & Dairy", "Bottom Shelf"),
            ("Greek Yogurt Strawberry", "100g", 60, "Cold Storage & Dairy", "Top Shelf"),
            ("Greek Yogurt Blueberry", "100g", 60, "Cold Storage & Dairy", "Top Shelf"),
            ("Greek Yogurt Mango", "100g", 60, "Cold Storage & Dairy", "Top Shelf"),
            ("Fresh Cream Pack", "250ml", 70, "Cold Storage & Dairy", "Middle Shelf"),
            ("Whipping Cream Tetra", "1L", 240, "Cold Storage & Dairy", "Top Shelf"),
            ("Condensed Milk Can", "400g", 140, "Cold Storage & Dairy", "Middle Shelf"),
            ("Butter Milk (Chaas)", "500ml", 20, "Cold Storage & Dairy", "Bottom Shelf"),
            ("Lassi Mango Flavor", "200ml", 25, "Cold Storage & Dairy", "Bottom Shelf"),
            ("Lassi Rose Flavor", "200ml", 25, "Cold Storage & Dairy", "Bottom Shelf"),
            ("Flavored Chocolate Milk", "200ml Bottle", 35, "Cold Storage & Dairy", "Middle Shelf"),
            ("Flavored Badam Milk", "200ml Can", 45, "Cold Storage & Dairy", "Middle Shelf")
        ],
        "aisle": "Aisle 02"
    },
    3: { # Bakery
        "brands": ["Britannia", "Modern", "English Oven", "Harvest Gold", "The Baker's Dozen", "Bremner"],
        "items": [
            ("Whole Wheat Sandwich Bread", "400g", 45, "Bakery Fresh", "Eye-Level Shelf"),
            ("White Bread Loaf", "400g", 38, "Bakery Fresh", "Eye-Level Shelf"),
            ("Multigrain Bread Loaf", "400g", 55, "Bakery Fresh", "Eye-Level Shelf"),
            ("Brown Bread Loaf", "400g", 48, "Bakery Fresh", "Eye-Level Shelf"),
            ("Garlic Butter Toast Bread", "200g", 65, "Bakery Fresh", "Top Shelf"),
            ("Burger Buns Pack", "4 Pcs", 35, "Bakery Fresh", "Middle Shelf"),
            ("Pav Bun Pack", "6 Pcs", 30, "Bakery Fresh", "Middle Shelf"),
            ("Hot Dog Roll Buns", "4 Pcs", 40, "Bakery Fresh", "Middle Shelf"),
            ("Pizza Base Pair", "2 Pcs", 40, "Bakery Fresh", "Middle Shelf"),
            ("Chocolate Cream Roll", "2 Pcs Pack", 35, "Bakery Treats", "Top Shelf"),
            ("Fruit Sponge Cake", "250g", 120, "Bakery Treats", "Display Counter"),
            ("Chocolate Fudge Muffin", "2 Pcs", 80, "Bakery Treats", "Display Counter"),
            ("Vanilla Cream Donut", "2 Pcs", 90, "Bakery Treats", "Display Counter"),
            ("Butter Croissant", "2 Pcs", 110, "Bakery Treats", "Top Shelf"),
            ("Fruit Rusk Crunchy", "300g", 60, "Bakery Crisps", "Bottom Shelf"),
            ("Milk Cake Traditional", "250g", 160, "Bakery Sweets", "Display Counter"),
            ("Chocolate Brownie Slice", "150g", 95, "Bakery Treats", "Display Counter")
        ],
        "aisle": "Aisle 03"
    },
    4: { # Rice & Grains
        "brands": ["Royal", "India Gate", "Fortune", "Daawat", "Aashirvaad", "24 Mantra Organic", "Kohinoor"],
        "items": [
            ("Rozana Basmati Rice", "5kg", 450, "Grains & Rice", "Bottom Shelf"),
            ("Super Extra Long Basmati", "5kg", 699, "Grains & Rice", "Bottom Shelf"),
            ("Tibhar Basmati Rice", "1kg", 140, "Grains & Rice", "Middle Shelf"),
            ("Dubar Basmati Rice", "1kg", 120, "Grains & Rice", "Middle Shelf"),
            ("Raw Sona Masoori Rice", "5kg", 320, "Grains & Rice", "Bottom Shelf"),
            ("Steam Sona Masoori Rice", "10kg", 620, "Grains & Rice", "Bottom Shelf"),
            ("Organic Brown Basmati Rice", "1kg", 180, "Grains & Health", "Top Shelf"),
            ("Red Matta Rice Kerala", "5kg", 380, "Grains & Regional", "Bottom Shelf"),
            ("Jasmine Fragrant Rice", "1kg", 220, "Grains & Specialty", "Top Shelf"),
            ("Whole Wheat Atta Shudh", "10kg", 385, "Flour & Atta", "Bottom Shelf"),
            ("Multigrain Atta Rich", "5kg", 295, "Flour & Atta", "Bottom Shelf"),
            ("Select MP Sharbati Atta", "5kg", 270, "Flour & Atta", "Middle Shelf"),
            ("Chana Sattu Flour", "500g", 75, "Flour & Pulses", "Top Shelf"),
            ("Maida Fine Wheat Flour", "1kg", 48, "Flour & Baking", "Middle Shelf"),
            ("Sooji Rava Granules", "1kg", 52, "Flour & Baking", "Middle Shelf"),
            ("Idli Rava Rice Coarse", "1kg", 55, "Flour & South", "Middle Shelf"),
            ("Besan Gram Flour", "1kg", 110, "Flour & Cooking", "Middle Shelf"),
            ("Ragi Finger Millet Flour", "1kg", 65, "Grains & Millets", "Top Shelf"),
            ("Jowar Sorghum Flour", "1kg", 75, "Grains & Millets", "Top Shelf"),
            ("Bajra Pearl Millet Flour", "1kg", 60, "Grains & Millets", "Top Shelf"),
            ("Rolled Oats Whole", "1kg", 195, "Breakfast Grains", "Eye-Level Shelf"),
            ("White Quinoa Organic", "500g", 240, "Grains & Health", "Top Shelf")
        ],
        "aisle": "Aisle 01"
    },
    5: { # Pulses & Lentils
        "brands": ["Tata Sampann", "Fortune", "Natureland Organic", "24 Mantra", "Rajdhani", "Catch"],
        "items": [
            ("Unpolished Toor Dal", "1kg", 165, "Pulses & Dal", "Middle Shelf"),
            ("Organic Yellow Moong Dal", "500g", 82, "Pulses & Dal", "Top Shelf"),
            ("Moong Chilka Dal", "1kg", 145, "Pulses & Dal", "Middle Shelf"),
            ("Whole Green Moong Sabut", "1kg", 135, "Pulses & Dal", "Middle Shelf"),
            ("Chana Dal Premium", "1kg", 98, "Pulses & Dal", "Middle Shelf"),
            ("Kabuli Chana Chickpeas", "1kg", 155, "Pulses & Pulses", "Middle Shelf"),
            ("Desi Black Chana", "1kg", 92, "Pulses & Pulses", "Middle Shelf"),
            ("Red Rajma Jammu", "1kg", 175, "Pulses & Beans", "Top Shelf"),
            ("Chitra Rajma Speckled", "1kg", 160, "Pulses & Beans", "Middle Shelf"),
            ("Urad Dal White Split", "1kg", 150, "Pulses & Dal", "Middle Shelf"),
            ("Urad Whole Black Sabut", "1kg", 140, "Pulses & Dal", "Middle Shelf"),
            ("Masoor Dal Red Split", "1kg", 110, "Pulses & Dal", "Middle Shelf"),
            ("Masoor Whole Brown", "1kg", 100, "Pulses & Dal", "Middle Shelf"),
            ("Black Eyed Beans (Lobia)", "500g", 65, "Pulses & Beans", "Top Shelf"),
            ("Green Peas Dried", "500g", 50, "Pulses & Beans", "Bottom Shelf"),
            ("White Peas Dried (Matar)", "1kg", 75, "Pulses & Beans", "Bottom Shelf"),
            ("Soya Chunks Protein", "200g", 45, "Proteins & Veg", "Eye-Level Shelf"),
            ("Soya Mini Nuggets", "200g", 45, "Proteins & Veg", "Eye-Level Shelf")
        ],
        "aisle": "Aisle 01"
    },
    6: { # Beverages
        "brands": ["Tropicana", "Real", "Red Label", "Taj Mahal", "Nescafe", "Bru", "Coca-Cola", "Pepsi", "Monster"],
        "items": [
            ("Assam Black Leaf Tea", "500g", 270, "Hot & Cold Drinks", "Eye-Level Shelf"),
            ("Masala Chai Tea Bags", "100 Bags", 210, "Hot & Cold Drinks", "Top Shelf"),
            ("Green Tea Lemon & Honey", "25 Bags", 165, "Hot & Cold Drinks", "Top Shelf"),
            ("Pure Chamomile Herbal Tea", "20 Bags", 240, "Hot & Cold Drinks", "Top Shelf"),
            ("Classic Instant Coffee", "100g Glass Jar", 235, "Hot & Cold Drinks", "Eye-Level Shelf"),
            ("Gold Roasted Filter Coffee", "200g", 185, "Hot & Cold Drinks", "Middle Shelf"),
            ("100% Real Orange Juice", "1L Carton", 125, "Juices & Drinks", "Bottom Shelf"),
            ("Mixed Fruit Juice", "1L Carton", 120, "Juices & Drinks", "Bottom Shelf"),
            ("Apple Juice Pure Crisp", "1L Carton", 130, "Juices & Drinks", "Bottom Shelf"),
            ("Pomegranate Fruit Juice", "1L Carton", 145, "Juices & Drinks", "Bottom Shelf"),
            ("Guava Fruit Drink Nectar", "1L Carton", 115, "Juices & Drinks", "Bottom Shelf"),
            ("Carbonated Cola Soft Drink", "1.25L Bottle", 65, "Sodas & Mixers", "Bottom Shelf"),
            ("Clear Lemon Lime Soda", "1.25L Bottle", 65, "Sodas & Mixers", "Bottom Shelf"),
            ("Orange Sparkling Soda", "1.25L Bottle", 65, "Sodas & Mixers", "Bottom Shelf"),
            ("Energy Drink Original Can", "250ml", 125, "Energy & Sports", "Eye-Level Shelf"),
            ("Isotonic Sports Electrolyte", "500ml", 50, "Energy & Sports", "Middle Shelf"),
            ("Natural Mineral Water", "1L Bottle", 20, "Water & Hydration", "Bottom Shelf"),
            ("Sparkling Mineral Water", "500ml Glass", 85, "Water & Hydration", "Top Shelf")
        ],
        "aisle": "Aisle 05"
    },
    7: { # Snacks
        "brands": ["Lay's", "Kurkure", "Haldiram's", "Bikano", "Doritos", "Pringles", "Nutraj", "Happilo"],
        "items": [
            ("Classic Salted Potato Chips", "150g", 50, "Snack World", "Eye-Level Shelf"),
            ("Magic Masala Potato Chips", "150g", 50, "Snack World", "Eye-Level Shelf"),
            ("Cream & Onion Chips", "150g", 50, "Snack World", "Eye-Level Shelf"),
            ("Nacho Cheese Tortilla Chips", "140g", 85, "Snack World", "Eye-Level Shelf"),
            ("Crunchy Masala Munch Sticks", "100g", 20, "Snack World", "Middle Shelf"),
            ("Pringles Sour Cream Original", "110g Can", 115, "Snack World", "Top Shelf"),
            ("Bhujia Sev Spicy", "400g Pack", 110, "Namkeen Corner", "Middle Shelf"),
            ("Navratna Mixture Namkeen", "400g Pack", 105, "Namkeen Corner", "Middle Shelf"),
            ("Khatta Meetha Mix", "400g Pack", 100, "Namkeen Corner", "Middle Shelf"),
            ("Moong Dal Fried Salted", "200g Pack", 60, "Namkeen Corner", "Middle Shelf"),
            ("Roasted Salted Almonds", "200g Pack", 260, "Nuts & Dry Fruits", "Top Shelf"),
            ("Raw Cashew Nuts Whole", "200g Pack", 280, "Nuts & Dry Fruits", "Top Shelf"),
            ("California Walnuts Kernels", "200g Pack", 320, "Nuts & Dry Fruits", "Top Shelf"),
            ("Raisins Seedless Black", "200g Pack", 130, "Nuts & Dry Fruits", "Middle Shelf"),
            ("Salted Roasted Pistachios", "200g Pack", 310, "Nuts & Dry Fruits", "Top Shelf"),
            ("Popcorn Butter Flavor Microwave", "3 Packs", 95, "Snack World", "Eye-Level Shelf")
        ],
        "aisle": "Aisle 06"
    },
    8: { # Biscuits & Cookies
        "brands": ["Britannia", "Parle", "Sunfeast", "Mondelez", "Unibic", "McVitie's", "Oreo"],
        "items": [
            ("Bourbon Dark Chocolate Biscuits", "150g", 40, "Snacks & Biscuits", "Middle Shelf"),
            ("Digestive High Fiber Biscuits", "250g", 75, "Snacks & Biscuits", "Top Shelf"),
            ("Classic Glucose Biscuit Mega Pack", "1kg", 120, "Snacks & Biscuits", "Bottom Shelf"),
            ("Good Day Cashew Cookies", "200g", 50, "Snacks & Biscuits", "Eye-Level Shelf"),
            ("Good Day Butter Cookies", "200g", 45, "Snacks & Biscuits", "Eye-Level Shelf"),
            ("Dark Fantasy Choco Fills", "300g Box", 150, "Snacks & Biscuits", "Top Shelf"),
            ("Oreo Vanilla Cream Biscuits", "120g", 35, "Snacks & Biscuits", "Eye-Level Shelf"),
            ("Oreo Chocolate Cream Biscuits", "120g", 35, "Snacks & Biscuits", "Eye-Level Shelf"),
            ("Marie Light Teatime Biscuits", "300g", 40, "Snacks & Biscuits", "Middle Shelf"),
            ("Butter Milk Crisp Rusks", "300g", 55, "Snacks & Biscuits", "Bottom Shelf"),
            ("Sugar Free Oatmeal Cookies", "150g", 110, "Healthy Snacks", "Top Shelf"),
            ("Wafer Roll Chocolate Sticks", "150g Tin", 90, "Snacks & Biscuits", "Eye-Level Shelf")
        ],
        "aisle": "Aisle 06"
    },
    9: { # Personal Care
        "brands": ["Dove", "Nivea", "Colgate", "Sensodyne", "Pears", "L'Oreal", "Head & Shoulders", "Dettol"],
        "items": [
            ("Herbal Neem & Aloe Body Wash", "250ml", 199, "Personal Care", "Middle Shelf"),
            ("Deep Moisture Body Lotion", "400ml", 340, "Personal Care", "Middle Shelf"),
            ("Complete Protection Toothpaste", "150g", 95, "Personal Care", "Eye-Level Shelf"),
            ("Sensitive Teeth Relief Gel", "100g", 160, "Personal Care", "Eye-Level Shelf"),
            ("Soft Mint Mouthwash Wash", "500ml", 230, "Personal Care", "Top Shelf"),
            ("Smooth & Silky Shampoo", "350ml", 290, "Hair Care", "Middle Shelf"),
            ("Anti-Dandruff Cool Shampoo", "350ml", 310, "Hair Care", "Middle Shelf"),
            ("Hair Conditioner Moisture", "180ml", 195, "Hair Care", "Middle Shelf"),
            ("Pure Glycerin Bath Soap Bar", "125g (3 Pack)", 165, "Personal Care", "Bottom Shelf"),
            ("Antiseptic Soap Protection", "125g (4 Pack)", 180, "Personal Care", "Bottom Shelf"),
            ("Shaving Foam Sensitive Skin", "200ml", 210, "Grooming", "Top Shelf"),
            ("Twin Blade Disposable Razors", "5 Pack", 135, "Grooming", "Top Shelf")
        ],
        "aisle": "Aisle 07"
    },
    10: { # Household Products
        "brands": ["Vim", "Surf Excel", "Ariel", "Tide", "Scotch-Brite", "Origami", "Godrej"],
        "items": [
            ("Lemon Dishwashing Liquid Gel", "500ml", 115, "Household Supplies", "Bottom Shelf"),
            ("Dishwashing Bar Lemon", "500g", 45, "Household Supplies", "Bottom Shelf"),
            ("Matics Top Load Powder", "2kg", 380, "Household Supplies", "Bottom Shelf"),
            ("Matics Front Load Powder", "2kg", 420, "Household Supplies", "Bottom Shelf"),
            ("Liquid Detergent Fabric Wash", "1L", 240, "Household Supplies", "Middle Shelf"),
            ("Fabric Conditioner Fresh", "1L", 210, "Household Supplies", "Middle Shelf"),
            ("Heavy Duty Scrub Pad", "3 Pack", 60, "Household Cleaning", "Eye-Level Shelf"),
            ("Kitchen Paper Towel Rolls", "2 Rolls", 99, "Paper & Tissue", "Top Shelf"),
            ("Facial Tissue Box Soft", "200 Pulls", 125, "Paper & Tissue", "Top Shelf"),
            ("Garbage Bags Medium Rolls", "30 Bags", 110, "Household Waste", "Bottom Shelf")
        ],
        "aisle": "Aisle 08"
    },
    11: { # Frozen Foods
        "brands": ["McCain", "Kwality Wall's", "Amul", "Godrej Yummiez", "Venky's", "Sumeru"],
        "items": [
            ("Crispy French Fries Frozen", "750g", 160, "Freezer Section", "Freezer 1"),
            ("Potato Cheese Shots", "400g", 145, "Freezer Section", "Freezer 1"),
            ("Veg Burger Patties", "360g (4 Pcs)", 130, "Freezer Section", "Freezer 1"),
            ("Royal Vanilla Ice Cream Tub", "1L", 220, "Freezer Sweets", "Freezer 2"),
            ("Chocolate Fudge Sundae Tub", "1L", 260, "Freezer Sweets", "Freezer 2"),
            ("Sweet Corn Frozen Kernels", "500g", 95, "Freezer Veg", "Freezer 3"),
            ("Green Peas Frozen Organic", "500g", 85, "Freezer Veg", "Freezer 3"),
            ("Chicken Nuggets Crispy", "500g", 280, "Freezer Non-Veg", "Freezer 4"),
            ("Paneer Tikka Frozen Snack", "300g", 190, "Freezer Section", "Freezer 1")
        ],
        "aisle": "Aisle 02"
    },
    12: { # Spices & Masala
        "brands": ["Everest", "MDH", "Catch", "MTR", "Tata Sampann", "Eastern"],
        "items": [
            ("Organic Turmeric Powder", "200g", 65, "Spices & Seasoning", "Top Shelf"),
            ("Kashmiri Red Chili Powder", "200g", 110, "Spices & Seasoning", "Middle Shelf"),
            ("Coriander Powder (Dhania)", "200g", 58, "Spices & Seasoning", "Middle Shelf"),
            ("Cumin Powder (Jeera)", "100g", 62, "Spices & Seasoning", "Top Shelf"),
            ("Aromatic Garam Masala", "100g", 85, "Spices & Seasoning", "Middle Shelf"),
            ("Royal Biryani Masala Pack", "100g", 95, "Spices & Blends", "Eye-Level Shelf"),
            ("Paneer Butter Masala Mix", "50g", 45, "Spices & Blends", "Eye-Level Shelf"),
            ("Chicken Curry Masala", "100g", 75, "Spices & Blends", "Eye-Level Shelf"),
            ("Whole Cumin Seeds (Jeera)", "200g", 90, "Whole Spices", "Top Shelf"),
            ("Black Pepper Whole Seeds", "100g", 130, "Whole Spices", "Top Shelf"),
            ("Green Cardamom Pods (Elaichi)", "50g", 180, "Whole Spices", "Top Shelf"),
            ("Cloves Whole (Laung)", "50g", 110, "Whole Spices", "Top Shelf")
        ],
        "aisle": "Aisle 01"
    },
    13: { # Cooking Oils & Ghee
        "brands": ["Fortune", "Saffola", "Dhara", "Gemini", "Borges", "Amul", "Gowardhan"],
        "items": [
            ("Refined Sunflower Oil", "1L Pouch", 145, "Edible Oils", "Bottom Shelf"),
            ("Refined Sunflower Oil Jar", "5L Can", 720, "Edible Oils", "Bottom Shelf"),
            ("Kachi Ghani Mustard Oil", "1L Bottle", 165, "Edible Oils", "Middle Shelf"),
            ("Filtered Groundnut Oil", "1L Pouch", 185, "Edible Oils", "Middle Shelf"),
            ("Extra Virgin Olive Oil", "500ml Glass", 550, "Specialty Oils", "Top Shelf"),
            ("Pure Cow Ghee Tin", "500ml", 360, "Ghee & Dairy", "Middle Shelf"),
            ("Pure Cow Ghee Jar", "1L", 695, "Ghee & Dairy", "Middle Shelf"),
            ("Cold Pressed Coconut Oil", "500ml", 210, "Specialty Oils", "Top Shelf")
        ],
        "aisle": "Aisle 01"
    },
    14: { # Cleaning Products
        "brands": ["Lysol", "Colin", "Harpic", "Domex", "Dettol", "Lizol", "Mr Muscle"],
        "items": [
            ("Disinfectant Surface Cleaner Citrus", "1L", 175, "Cleaning Essentials", "Middle Shelf"),
            ("Pine Floor Disinfectant Fluid", "1L", 140, "Cleaning Essentials", "Bottom Shelf"),
            ("Glass & Multi-Surface Cleaner", "500ml Spray", 110, "Cleaning Essentials", "Eye-Level Shelf"),
            ("Toilet Bowl Cleaner Liquid", "1L", 185, "Sanitation Care", "Bottom Shelf"),
            ("Bathroom Cleaner Spray Gel", "500ml", 145, "Sanitation Care", "Middle Shelf"),
            ("Microfiber Cleaning Cloths", "3 Pack", 120, "Cleaning Accessories", "Eye-Level Shelf"),
            ("Sponge Wipe Absorbent", "3 Pack", 85, "Cleaning Accessories", "Eye-Level Shelf")
        ],
        "aisle": "Aisle 08"
    },
    15: { # Baby Care
        "brands": ["Pampers", "Huggies", "Johnson's", "Himalaya Baby", "Mee Mee", "Cerelac"],
        "items": [
            ("Baby Dry Diapers Pants (M)", "44 Count", 699, "Baby Corner", "Bottom Shelf"),
            ("Baby Dry Diapers Pants (L)", "42 Count", 749, "Baby Corner", "Bottom Shelf"),
            ("Gentle Baby Wet Wipes", "72 Sheets", 145, "Baby Hygiene", "Eye-Level Shelf"),
            ("Baby Gentle Shampoo", "200ml", 195, "Baby Bath", "Middle Shelf"),
            ("Nourishing Baby Powder", "200g", 160, "Baby Care", "Middle Shelf"),
            ("Baby Cereal Wheat Apple", "300g", 240, "Baby Food", "Top Shelf")
        ],
        "aisle": "Aisle 09"
    },
    16: { # Pet Care
        "brands": ["Pedigree", "Whiskas", "Meat Up", "Drools", "Purepet"],
        "items": [
            ("Dry Dog Food Chicken & Vegetables", "3kg", 680, "Pet World", "Bottom Shelf"),
            ("Wet Dog Food Gravy Pouch", "100g (4 Pack)", 160, "Pet World", "Middle Shelf"),
            ("Ocean Fish Dry Cat Food", "1.2kg", 390, "Pet World", "Bottom Shelf"),
            ("Cat Gravy Wet Food Pouch", "85g (4 Pack)", 150, "Pet World", "Middle Shelf"),
            ("Pet Shampoo Flea Defense", "200ml", 250, "Pet Hygiene", "Top Shelf")
        ],
        "aisle": "Aisle 10"
    },
    17: { # Breakfast & Instant Food
        "brands": ["Kellogg's", "Quaker", "Maggi", "Top Ramen", "Yippee", "Knorr", "MTR"],
        "items": [
            ("Corn Flakes Real Honey & Almonds", "300g", 190, "Breakfast Bay", "Eye-Level Shelf"),
            ("Chocos Chocolate Flakes", "375g", 210, "Breakfast Bay", "Eye-Level Shelf"),
            ("Muesli Fruit & Nut Gourmet", "750g", 420, "Breakfast Bay", "Top Shelf"),
            ("Instant Masala Noodles 4-Pack", "280g", 56, "Instant Foods", "Middle Shelf"),
            ("Atta Masala Noodles Pack", "300g", 65, "Instant Foods", "Middle Shelf"),
            ("Instant Tomato Soup Mix", "4 Servings", 55, "Soups & Snacks", "Top Shelf"),
            ("Ready-to-Eat Dal Makhani", "300g Retort", 110, "Ready Meals", "Eye-Level Shelf")
        ],
        "aisle": "Aisle 05"
    },
    18: { # Sauces & Condiments
        "brands": ["Heinz", "Kissan", "FunFoods", "Veeba", "Ching's Secret", "Sun-Bird"],
        "items": [
            ("Fresh Tomato Ketchup Bottle", "950g", 145, "Sauces & Condiments", "Middle Shelf"),
            ("Creamy Eggless Mayonnaise", "400g Jar", 125, "Sauces & Condiments", "Eye-Level Shelf"),
            ("Garlic Chili Chinese Sauce", "200g", 65, "Asian Condiments", "Top Shelf"),
            ("Dark Soy Sauce Bottle", "210ml", 55, "Asian Condiments", "Top Shelf"),
            ("Schezwan Chutney Dip", "250g", 85, "Sauces & Dips", "Eye-Level Shelf"),
            ("Mixed Fruit Jam Glass Jar", "500g", 160, "Spreads & Jams", "Middle Shelf")
        ],
        "aisle": "Aisle 06"
    },
    19: { # Organic & Gourmet
        "brands": ["24 Mantra", "Organic Tattva", "Epigamia", "Lindt", "Ferrero Rocher"],
        "items": [
            ("Organic Extra Virgin Honey", "500g Jar", 299, "Gourmet Section", "Top Shelf"),
            ("Imported Dark Chocolate 70%", "100g Bar", 240, "Gourmet Sweets", "Eye-Level Shelf"),
            ("Gourmet Hazelnut Chocolate Spread", "350g Jar", 380, "Gourmet Sweets", "Top Shelf"),
            ("Artisanal Rosemary Crackers", "150g", 185, "Gourmet Snacks", "Middle Shelf"),
            ("Organic Green Tea Leaves", "100g Tin", 280, "Gourmet Drinks", "Top Shelf")
        ],
        "aisle": "Aisle 11"
    },
    20: { # Meat & Seafood
        "brands": ["Fresh Cut", "Licious", "MeatOne", "Ocean King", "Farm Fresh"],
        "items": [
            ("Fresh Chicken Curry Cut", "500g", 160, "Fresh Meat", "Chilled Tray 1"),
            ("Boneless Chicken Breast Cubes", "400g", 210, "Fresh Meat", "Chilled Tray 1"),
            ("Fresh Farm Eggs Brown", "12 Count", 110, "Poultry & Eggs", "Middle Shelf"),
            ("Fresh Farm Eggs White", "30 Count Tray", 210, "Poultry & Eggs", "Bottom Shelf"),
            ("Freshwater Rohu Fish Cut", "500g", 240, "Seafood Fresh", "Chilled Tray 2"),
            ("Cleaned Tiger Prawns Medium", "250g", 350, "Seafood Fresh", "Chilled Tray 3")
        ],
        "aisle": "Aisle 12"
    }
}

VARIANTS = [
    ("Standard Pack", 1.0, "Regular consumer packaging."),
    ("Family Saver Pack", 1.8, "Value size family pack."),
    ("Value Combo Pack", 1.4, "Special value combo edition."),
    ("Organic Choice", 1.25, "Certified organic natural choice."),
    ("Premium Select", 1.35, "Handpicked premium grade product."),
    ("Eco Refill Pack", 0.9, "Environment friendly refill package.")
]

SHELVES = ["Top Shelf", "Middle Shelf", "Eye-Level Shelf", "Bottom Shelf", "Display Counter", "Special Basket"]

def generate_1000_products():
    products = []
    prod_id = 1
    
    # We target at least 1,050 products total (approx 52-55 products per category)
    for cat_id, cat_info in CAT_PRODUCTS_DATA.items():
        brands = cat_info["brands"]
        items = cat_info["items"]
        default_aisle = cat_info["aisle"]
        img_list = CATEGORY_IMAGES.get(cat_id, CATEGORY_IMAGES[1])
        
        count_for_cat = 0
        target_per_cat = 53
        
        while count_for_cat < target_per_cat:
            for item in items:
                if count_for_cat >= target_per_cat:
                    break
                
                brand = random.choice(brands)
                item_name_base, size, base_price, section, shelf_hint = item
                variant_name, price_mult, var_desc = VARIANTS[count_for_cat % len(VARIANTS)]
                
                # Format name
                if count_for_cat % 3 == 0:
                    full_name = f"{brand} {item_name_base} {size}"
                elif count_for_cat % 3 == 1:
                    full_name = f"{brand} {item_name_base} ({variant_name})"
                else:
                    full_name = f"{item_name_base} by {brand} - {size}"
                
                desc = f"{full_name}. High quality supermarket product under {section}. {var_desc}"
                price = round(base_price * price_mult * random.uniform(0.95, 1.15), 2)
                stock = random.choice([0, 5, 12, 25, 45, 60, 85, 120, 150])
                aisle = default_aisle
                shelf = random.choice(SHELVES)
                image_url = random.choice(img_list)
                
                products.append((
                    prod_id,
                    cat_id,
                    full_name,
                    desc,
                    price,
                    stock,
                    aisle,
                    section,
                    shelf,
                    image_url
                ))
                prod_id += 1
                count_for_cat += 1

    print(f"Generated total {len(products)} products across {len(CATEGORIES)} categories.")
    return products

def update_sql_file(products):
    sql_path = os.path.join(os.path.dirname(__file__), "..", "database", "grocery_finder.sql")
    
    lines = []
    lines.append("-- ========================================================")
    lines.append("-- Grocery Finder in Supermarket Database Schema & Seed Data")
    lines.append("-- Database: grocery_finder")
    lines.append("-- Stack: PHP 8.x + MySQL 8.x / MariaDB (XAMPP)")
    lines.append("-- ========================================================\n")
    lines.append("CREATE DATABASE IF NOT EXISTS `grocery_finder` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;")
    lines.append("USE `grocery_finder`;\n")
    
    lines.append("DROP TABLE IF EXISTS `stock_logs`;")
    lines.append("DROP TABLE IF EXISTS `bill_items`;")
    lines.append("DROP TABLE IF EXISTS `bills`;")
    lines.append("DROP TABLE IF EXISTS `cart`;")
    lines.append("DROP TABLE IF EXISTS `products`;")
    lines.append("DROP TABLE IF EXISTS `categories`;")
    lines.append("DROP TABLE IF EXISTS `staff`;\n")
    
    lines.append("""CREATE TABLE `staff` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'employee') NOT NULL DEFAULT 'employee',
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n""")

    lines.append("""CREATE TABLE `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE,
  `icon` VARCHAR(50) NOT NULL DEFAULT 'fa-box',
  `description` TEXT,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n""")

    lines.append("""CREATE TABLE `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT,
  `price` DECIMAL(10,2) NOT NULL,
  `stock_quantity` INT NOT NULL DEFAULT 0,
  `aisle_number` VARCHAR(20) NOT NULL,
  `section_name` VARCHAR(50) NOT NULL,
  `shelf_number` VARCHAR(50) NOT NULL,
  `image` VARCHAR(255) NOT NULL DEFAULT 'default-product.png',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n""")

    lines.append("""CREATE TABLE `cart` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `session_id` VARCHAR(128) NOT NULL,
  `product_id` INT NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `session_product` (`session_id`, `product_id`),
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n""")

    lines.append("""CREATE TABLE `bills` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_number` VARCHAR(50) NOT NULL UNIQUE,
  `customer_name` VARCHAR(100) NOT NULL DEFAULT 'Guest Customer',
  `customer_phone` VARCHAR(20) DEFAULT '',
  `customer_email` VARCHAR(100) DEFAULT '',
  `total_amount` DECIMAL(10,2) NOT NULL,
  `item_count` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n""")

    lines.append("""CREATE TABLE `bill_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `bill_id` INT NOT NULL,
  `product_id` INT NULL,
  `product_name` VARCHAR(150) NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `quantity` INT NOT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (`bill_id`) REFERENCES `bills` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n""")

    lines.append("""CREATE TABLE `stock_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `staff_id` INT NOT NULL,
  `field_changed` VARCHAR(50) NOT NULL,
  `old_value` VARCHAR(255) NOT NULL,
  `new_value` VARCHAR(255) NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n""")

    lines.append("-- SEED STAFF ACCOUNTS")
    lines.append("""INSERT INTO `staff` (`id`, `name`, `username`, `email`, `password_hash`, `role`, `status`) VALUES
(1, 'System Administrator', 'admin', 'admin@groceryfinder.com', '$2y$10$heS2XUHOyE7qy20hAlya8eFkQ1OhAIbuEUCUcrUYt2OddQxXM6kdy', 'admin', 'active'),
(2, 'Store Floor Employee', 'employee', 'staff@groceryfinder.com', '$2y$10$fpS6duhQ/vqIwyJuN17gYuuhpT0B.4opRbJX8PGU9WjHtJa6Y.gS2', 'employee', 'active');\n""")

    lines.append("-- SEED CATEGORIES")
    cat_vals = []
    for c_id, c_name, c_icon, c_desc in CATEGORIES:
        esc_name = c_name.replace("'", "''")
        esc_desc = c_desc.replace("'", "''")
        cat_vals.append(f"({c_id}, '{esc_name}', '{c_icon}', '{esc_desc}', 'active')")
    lines.append("INSERT INTO `categories` (`id`, `name`, `icon`, `description`, `status`) VALUES\n" + ",\n".join(cat_vals) + ";\n")

    lines.append("-- SEED 1000+ PRODUCTS WITH IMAGES")
    prod_chunks = []
    for chunk_start in range(0, len(products), 100):
        chunk = products[chunk_start:chunk_start+100]
        vals = []
        for p in chunk:
            p_id, c_id, name, desc, price, stock, aisle, section, shelf, img = p
            esc_name = name.replace("'", "''")
            esc_desc = desc.replace("'", "''")
            esc_section = section.replace("'", "''")
            esc_shelf = shelf.replace("'", "''")
            esc_img = img.replace("'", "''")
            vals.append(f"({p_id}, {c_id}, '{esc_name}', '{esc_desc}', {price:.2f}, {stock}, '{aisle}', '{esc_section}', '{esc_shelf}', '{esc_img}')")
        lines.append("INSERT INTO `products` (`id`, `category_id`, `name`, `description`, `price`, `stock_quantity`, `aisle_number`, `section_name`, `shelf_number`, `image`) VALUES\n" + ",\n".join(vals) + ";\n")

    lines.append("ALTER TABLE `staff` AUTO_INCREMENT = 10;")
    lines.append("ALTER TABLE `categories` AUTO_INCREMENT = 30;")
    lines.append(f"ALTER TABLE `products` AUTO_INCREMENT = {len(products) + 10};")

    with open(sql_path, "w", encoding="utf-8") as f:
        f.write("\n".join(lines))
    
    print(f"Successfully updated {sql_path} with {len(products)} products!")

if __name__ == "__main__":
    products = generate_1000_products()
    update_sql_file(products)
