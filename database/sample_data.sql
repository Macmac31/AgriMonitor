INSERT INTO activities (plot_id,type_id,title,activity_date) VALUES
(1,1,'Planted corn',CURDATE() - INTERVAL 1 DAY),
(2,2,'Irrigated rice field',CURDATE() - INTERVAL 2 DAY),
(1,3,'Applied organic fertilizer',CURDATE() - INTERVAL 4 DAY),
(3,4,'Harvested tomato',CURDATE() - INTERVAL 6 DAY),
(3,1,'Planted eggplant',CURDATE() - INTERVAL 9 DAY),
(2,5,'Checked rice for pests',CURDATE() - INTERVAL 12 DAY),
(3,2,'Irrigated vegetables',CURDATE() - INTERVAL 15 DAY),
(1,5,'Weeded corn rows',CURDATE() - INTERVAL 20 DAY);
