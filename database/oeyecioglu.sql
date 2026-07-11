-- =====================================================================
--  oeyecioglu — Personal Academic Web Application (English)
--  MySQL / MariaDB schema + seed data
--
--  INSTALL
--  -------
--  cPanel:  create the database in the panel, then phpMyAdmin > Import
--           this file. Do NOT add CREATE DATABASE / USE here.
--
--  No admin account is seeded here (credentials are never committed).
--  After importing, create the first admin with:
--      php bin/create-admin.php <username> <email> "<full name>" <password>
--
--  This dump mirrors the working English database.
-- =====================================================================


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `about_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `about_images` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `position` enum('about_hero','about_right_top','about_left_block','about_inline') NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `alt_text` varchar(200) NOT NULL DEFAULT '',
  `width` smallint(5) unsigned NOT NULL DEFAULT 0,
  `height` smallint(5) unsigned NOT NULL DEFAULT 0,
  `sort_order` smallint(6) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ix_about_images_pos` (`position`,`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `about_images` WRITE;
/*!40000 ALTER TABLE `about_images` DISABLE KEYS */;
INSERT INTO `about_images` VALUES (1,'about_hero','about/2026/0709-0153d42224cc68d5.png','Assoc. Prof. ?nder Eyecio?lu',440,550,1,'2026-07-09 06:48:20');
/*!40000 ALTER TABLE `about_images` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `about_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `about_sections` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `section_key` varchar(60) NOT NULL,
  `title` varchar(180) NOT NULL,
  `content` mediumtext NOT NULL,
  `sort_order` smallint(6) NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_about_key` (`section_key`),
  KEY `ix_about_sort` (`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `about_sections` WRITE;
/*!40000 ALTER TABLE `about_sections` DISABLE KEYS */;
INSERT INTO `about_sections` VALUES (1,'biography','Biography','<p>I am an associate professor in the <strong>Department of Computer Engineering</strong> at the Faculty of Engineering, Bolu Abant Izzet Baysal University. I completed my BSc, MSc and PhD degrees in the Department of Physics at Yildiz Technical University; my doctoral thesis focused on computer simulations of the electronic structure of carbon nanotubes (2012, honor student, 3.66).</p>\n<p>I began my academic career as a research assistant at Yildiz Technical University in 2013. I later held faculty and department-chair positions at Istanbul Gelisim University and Istanbul Nisantasi University. I have been at Bolu Abant Izzet Baysal University since 2021, and served as Vice Dean of the Faculty of Engineering between 2021 and 2025.</p>\n<p>My research connects my background in computational physics with computer engineering: it ranges from molecular dynamics simulations of nanostructures, to machine-learning prediction of material properties, and on to quantum machine learning and hybrid classical–quantum models.</p>',1,'2026-07-09 07:48:31'),(2,'research','Research Areas','<p>My research connects three different scales of <em>computation</em>: simulation at the atomic scale, learning at the data scale, and parallelism at the hardware scale.</p>\n<ul>\n  <li><strong>Quantum Computing and Quantum Machine Learning:</strong> Variational quantum circuits, quantum neural network (QNN) architectures, feature-map and ansatz design; hybrid classical–quantum transfer learning.</li>\n  <li><strong>Deep Learning and Machine Learning:</strong> Regression-based material property prediction, renewable energy and smart grid stability forecasting, medical data classification.</li>\n  <li><strong>High-Performance Computing (HPC):</strong> Parallel algorithm design with CUDA, OpenMP and MPI; GPU-accelerated image processing.</li>\n  <li><strong>Nanotechnology and Computational Physics:</strong> Tight-binding molecular dynamics simulations of single-walled carbon nanotubes, strain-induced band-gap modulation, radiation absorption parameters.</li>\n</ul>',2,'2026-07-09 07:48:31'),(3,'education','Education','<ul>\n  <li><strong>PhD</strong> — Yildiz Technical University, Institute of Science / Physics (2012). GPA 3.66, honor student.<br>\n      <em>Thesis:</em> Computer simulations of the electronic structure of carbon nanotubes.</li>\n  <li><strong>MSc</strong> — Yildiz Technical University, Institute of Science / Physics (2005). GPA 3.36.<br>\n      An 80-node Linux HPC cluster was established as part of a Scientific Research Project.</li>\n  <li><strong>BSc</strong> — Yildiz Technical University, Physics (2000).<br>\n      <em>Undergraduate thesis:</em> Thermonuclear fission reactors.</li>\n</ul>',3,'2026-07-09 07:48:31'),(4,'teaching','Courses Taught','<p><strong>Undergraduate:</strong> Operating Systems, Automata Theory, Parallel Programming, Data Structures and Algorithms, Fundamentals of Quantum Computing.</p>\n<p><strong>Graduate:</strong> Deep Learning and Applications, Linux and Linux Networks, Advanced Java Programming, Quantum Computers and Quantum Information Theory.</p>',4,'2026-07-09 07:48:31');
/*!40000 ALTER TABLE `about_sections` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `activities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activities` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(250) NOT NULL,
  `activity_type` enum('conference','project','review','talk','patent','thesis') NOT NULL DEFAULT 'conference',
  `image` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(160) NOT NULL DEFAULT '',
  `activity_date` date DEFAULT NULL,
  `link` varchar(500) DEFAULT NULL,
  `sort_order` smallint(6) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ix_act_type` (`activity_type`,`sort_order`),
  KEY `ix_act_date` (`activity_date`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `activities` WRITE;
/*!40000 ALTER TABLE `activities` DISABLE KEYS */;
INSERT INTO `activities` VALUES (1,'ICRERA — Technical Chair and International Advisory Board Membership','conference',NULL,'<p>Since 2018 I have served as technical chair and international advisory board member at the <strong>International Conference on Renewable Energy Research and Applications</strong>. I am responsible for running the paper review process and planning the technical sessions.</p>','International','2018-01-01',NULL,1,'2026-07-08 13:08:06'),(2,'icSmartGrid — Technical Chair and International Advisory Board Membership','conference',NULL,'<p>Since 2018 I have served as technical chair and advisory board member at the <strong>International Conference on Smart Grid</strong>, focused on smart grid technologies.</p>','International','2018-01-01',NULL,2,'2026-07-08 13:08:06'),(3,'BxCom — Development of Build-Up Factor Calculation Software','project',NULL,'<p>I served as the executive director on this <strong>TÜBİTAK</strong>-funded project. We developed the licensed software <strong>BXCom</strong>, which takes into account the interaction aspect of radiation, enables appropriate calculations in different geometries, and provides a user interface for experimental inquiry.</p><p><em>Role:</em> Project Director · November 2015 – July 2017</p>','Istanbul, Türkiye','2015-11-01',NULL,3,'2026-07-08 13:08:06'),(4,'Determination of Characteristics and Optimization with Machine Learning','project',NULL,'<p>I took part as a <em>researcher</em> in this study carried out under the Scientific Research Projects program of Yildiz Technical University. 2021 – 2023.</p>','Istanbul, Türkiye','2021-01-01',NULL,4,'2026-07-08 13:08:06'),(5,'Measurement of Entities in Virtual Reality Experiences','project',NULL,'<p>I took part as a <em>researcher</em> in this project carried out at Istanbul Nisantasi University. August 2019 – September 2023.</p>','Istanbul, Türkiye','2019-08-01',NULL,5,'2026-07-08 13:08:06'),(6,'Decision Making by Image Processing Technique in Virtual Classroom Applications','project',NULL,'<p>I served as an <em>advisor</em> on this project carried out at Yildiz Technical University. 2016 – 2019.</p>','Istanbul, Türkiye','2016-01-01',NULL,6,'2026-07-08 13:08:06'),(7,'An Integrative Analysis System','patent',NULL,'<p>A system for the integrative analysis of cancer clinical and genomic data using machine learning.</p><p><em>Inventors:</em> Önder Eyecioğlu, Özlem Mutlu, Murat Beken, Zeynep Birsu Cincin · Turkish Patent and Trademark Office, 06.11.2020</p>','Türkiye','2020-11-06',NULL,7,'2026-07-08 13:08:06'),(8,'Wheelchair Controlled by Eye-Blinking Movements','patent',NULL,'<p>A system that lets a patient control a wheelchair using only eye-blinking movements, without wearing glasses or attaching probes to the nerves around the eyes.</p><p><em>Inventor:</em> Önder Eyecioğlu · Turkish Patent and Trademark Office, 23.10.2017</p>','Türkiye','2017-10-23',NULL,8,'2026-07-08 13:08:06'),(9,'Automatic Accident Detection and Warning Device','patent',NULL,'<p>A device that activates in the event of an accident, categorizes the severity of the accident, and notifies the necessary units.</p><p><em>Inventor:</em> Önder Eyecioğlu · Turkish Patent and Trademark Office, 05.05.2017</p>','Türkiye','2017-05-05',NULL,9,'2026-07-08 13:08:06'),(10,'PhD Thesis Supervision — Applications of Quantum Computing and Quantum Machine Learning to 1D/2D Signal Processing and Computer Vision Tasks','thesis',NULL,'<p><strong>Student:</strong> Batuhan Hangün · Yildiz Technical University, 2024.</p>','Istanbul, Türkiye','2024-01-01',NULL,10,'2026-07-08 13:08:06'),(11,'PhD Thesis Supervision — Next-Generation Radiation Shields: Epoxy-Based Metal Oxide Micro- and Nano-Structured Composites','thesis',NULL,'<p><strong>Student:</strong> Yaşar Karabul · Yildiz Technical University, 2021.</p>','Istanbul, Türkiye','2021-01-01',NULL,11,'2026-07-08 13:08:06'),(12,'MSc Thesis Supervision — Parallelization of Image Enhancement Methods on GPU-Based Systems','thesis',NULL,'<p><strong>Student:</strong> Abdulkadir Türkan · Bolu Abant Izzet Baysal University, 2025.</p>','Bolu, Türkiye','2025-01-01',NULL,12,'2026-07-08 13:08:06'),(13,'International Journal of Engineering Science and Application — Editorship','review',NULL,'<p>I serve as an editor of the <strong>International Journal of Engineering Science and Application</strong>, which publishes in the field of engineering sciences.</p>','International','2025-06-29',NULL,13,'2026-07-08 13:08:06');
/*!40000 ALTER TABLE `activities` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admins` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(60) NOT NULL,
  `email` varchar(190) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_username` (`username`),
  UNIQUE KEY `uq_admins_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `admins` WRITE;
/*!40000 ALTER TABLE `admins` DISABLE KEYS */;
-- Admin credentials are intentionally NOT seeded here.
-- Create the first admin after import:  php bin/create-admin.php <username> <email> "<full name>" <password>
/*!40000 ALTER TABLE `admins` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `experiences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `experiences` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `category` enum('academic','administrative','work','service') NOT NULL DEFAULT 'academic',
  `title` varchar(180) NOT NULL,
  `organization` varchar(220) NOT NULL,
  `location` varchar(120) NOT NULL DEFAULT '',
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT 0,
  `description` text DEFAULT NULL,
  `sort_order` smallint(6) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `ix_exp_category` (`category`,`sort_order`),
  KEY `ix_exp_start` (`start_date`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `experiences` WRITE;
/*!40000 ALTER TABLE `experiences` DISABLE KEYS */;
INSERT INTO `experiences` VALUES (1,'academic','Assoc. Prof.','Bolu Abant Izzet Baysal University, Faculty of Engineering, Department of Computer Engineering','Bolu, Türkiye','2023-03-01',NULL,1,NULL,1),(2,'academic','Asst. Prof.','Bolu Abant Izzet Baysal University, Faculty of Engineering, Department of Computer Engineering','Bolu, Türkiye','2021-07-01','2023-03-01',0,NULL,2),(3,'academic','Asst. Prof.','Istanbul Nisantasi University, Faculty of Engineering, Department of Computer Engineering','Istanbul, Türkiye','2016-09-01','2021-07-01',0,NULL,3),(4,'academic','Asst. Prof.','Istanbul Gelisim University, Faculty of Engineering, Department of Computer Engineering','Istanbul, Türkiye','2013-09-01','2016-09-01',0,NULL,4),(5,'academic','Research Assistant','Yildiz Technical University, Faculty of Arts and Sciences, Department of Physics','Istanbul, Türkiye','2013-09-01','2016-09-01',0,NULL,5),(6,'academic','Lecturer','Istanbul Halic University, Vocational School','Istanbul, Türkiye','2012-09-01','2013-09-01',0,NULL,6),(7,'administrative','Vice Dean','Bolu Abant Izzet Baysal University, Faculty of Engineering','Bolu, Türkiye','2021-11-01','2025-01-01',0,NULL,1),(8,'administrative','Head of Department','Istanbul Nisantasi University, Faculty of Engineering, Department of Computer Engineering','Istanbul, Türkiye','2016-09-01','2021-06-01',0,NULL,2),(9,'administrative','Director of the Graduate School','Istanbul Nisantasi University, Graduate School of Natural Sciences','Istanbul, Türkiye','2019-05-01','2019-08-01',0,NULL,3),(10,'administrative','Deputy Director of the Graduate School','Istanbul Nisantasi University, Graduate School of Natural Sciences','Istanbul, Türkiye','2017-12-01','2019-06-01',0,NULL,4),(11,'administrative','Director of the Graduate School','Istanbul Gelisim University, Graduate School of Natural Sciences','Istanbul, Türkiye','2014-09-01','2015-09-01',0,NULL,5),(12,'work','Founder / Owner','ZeCom Information Technology','Istanbul, Türkiye','2016-01-01','2018-01-01',0,NULL,1),(13,'work','Linux System Administrator','Universal Hospital Group, Information Technology Center','Istanbul, Türkiye','2012-01-01','2013-01-01',0,NULL,2),(14,'service','Technical Chair & International Advisory Board Member','International Conference on Renewable Energy Research and Applications (ICRERA)','','2018-01-01',NULL,1,'IEEE-supported international conference in the field of renewable energy research.',1),(15,'service','Technical Chair & International Advisory Board Member','International Conference on Smart Grid (icSmartGrid)','','2018-01-01',NULL,1,'International conference in the field of smart grid technologies.',2);
/*!40000 ALTER TABLE `experiences` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `messages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `ip_address` varchar(45) NOT NULL DEFAULT '',
  `user_agent` varchar(255) NOT NULL DEFAULT '',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ix_msg_unread` (`is_read`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `messages` WRITE;
/*!40000 ALTER TABLE `messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `messages` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `posts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `posts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(250) NOT NULL,
  `slug` varchar(250) NOT NULL,
  `excerpt` varchar(500) NOT NULL DEFAULT '',
  `content` longtext NOT NULL,
  `featured_image` varchar(255) DEFAULT NULL,
  `status` enum('draft','published') NOT NULL DEFAULT 'draft',
  `views` int(10) unsigned NOT NULL DEFAULT 0,
  `published_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_posts_slug` (`slug`),
  KEY `ix_posts_status_date` (`status`,`published_at`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `posts` WRITE;
/*!40000 ALTER TABLE `posts` DISABLE KEYS */;
INSERT INTO `posts` VALUES (1,'Introduction to Quantum Machine Learning: Variational Circuits','introduction-to-quantum-machine-learning-variational-circuits','Variational quantum circuits (VQC) are the fundamental building block of quantum machine learning in the NISQ era. This post walks step by step through feature maps, ansatz design and the parameter-shift rule.','<p>In this era, when noisy intermediate-scale quantum (NISQ) hardware operates without error correction, <strong>variational quantum circuits</strong> (VQC) offer a practical approach that combines classical optimization with quantum circuits.</p>\n\n<h3>1. Embedding classical data into a quantum state</h3>\n<p>A classical feature vector $\\mathbf{x} \\in \\mathbb{R}^n$ is mapped to a state in Hilbert space through a <em>feature map</em> $\\Phi$:</p>\n$$ |\\psi(\\mathbf{x})\\rangle = U_{\\Phi(\\mathbf{x})}\\,|0\\rangle^{\\otimes n} $$\n<p>In the case of angle embedding, a rotation gate is applied to each qubit:</p>\n$$ U_{\\Phi(\\mathbf{x})} = \\bigotimes_{i=1}^{n} R_Y(x_i), \\qquad R_Y(\\theta) = \\begin{pmatrix} \\cos\\frac{\\theta}{2} & -\\sin\\frac{\\theta}{2} \\\\ \\sin\\frac{\\theta}{2} & \\cos\\frac{\\theta}{2} \\end{pmatrix} $$\n\n<h3>2. Ansatz: the trainable layer</h3>\n<p>The embedded state is passed through a trainable unitary circuit (ansatz) with parameters $\\boldsymbol{\\theta}$. For a hardware-efficient ansatz with $L$ layers:</p>\n$$ U(\\boldsymbol{\\theta}) = \\prod_{\\ell=1}^{L} \\left[ W_{\\text{ent}} \\bigotimes_{i=1}^{n} R_Y(\\theta_{\\ell,i}) \\right] $$\n<p>Here $W_{\\text{ent}}$ is the chain of CNOTs that entangles neighboring qubits.</p>\n\n<h3>3. Measurement and cost function</h3>\n<p>The output of the circuit is the expectation value of an observable (usually the $Z$ Pauli operator):</p>\n$$ f(\\mathbf{x}; \\boldsymbol{\\theta}) = \\langle \\psi(\\mathbf{x}) | U^{\\dagger}(\\boldsymbol{\\theta})\\, \\hat{Z}_1 \\, U(\\boldsymbol{\\theta}) | \\psi(\\mathbf{x}) \\rangle $$\n<p>In binary classification this value is turned into a probability with a sigmoid, and the cross-entropy loss is minimized.</p>\n\n<h3>4. The parameter-shift rule</h3>\n<p>Backpropagation cannot be applied directly to quantum circuits. However, the derivative of gates such as $R_Y$ can be computed <strong>exactly</strong> with two circuit evaluations:</p>\n$$ \\frac{\\partial f}{\\partial \\theta_j} = \\frac{1}{2}\\left[ f\\!\\left(\\theta_j + \\frac{\\pi}{2}\\right) - f\\!\\left(\\theta_j - \\frac{\\pi}{2}\\right) \\right] $$\n<p>This is <em>not</em> a finite-difference approximation; it is an analytic identity. That is why the gradient remains unbiased despite noise.</p>\n\n<h3>5. The barren plateau problem</h3>\n<p>In randomly initialized deep ansätze, the variance of the gradient decreases exponentially with the number of qubits:</p>\n$$ \\operatorname{Var}\\left[\\frac{\\partial f}{\\partial \\theta_j}\\right] \\sim \\mathcal{O}\\!\\left(2^{-n}\\right) $$\n<p>In practice, layer-by-layer training, local cost functions and smart parameter-initialization strategies are used to avoid this.</p>\n\n<h3>Source code</h3>\n<pre><code>import pennylane as qml\nfrom pennylane import numpy as np\n\nn_qubits = 4\ndev = qml.device(\"default.qubit\", wires=n_qubits)\n\n@qml.qnode(dev)\ndef circuit(x, theta):\n    qml.AngleEmbedding(x, wires=range(n_qubits), rotation=\"Y\")\n    qml.BasicEntanglerLayers(theta, wires=range(n_qubits))\n    return qml.expval(qml.PauliZ(0))\n</code></pre>\n\n<p>In our group\'s work on wind-energy forecasting and smart-grid stability, we observed that this architecture is quite sensitive to the choice of feature map and ansatz. For details, see our ISVLSI 2025 paper on the <em>Publications</em> page.</p>',NULL,'published',2,'2026-05-18 10:00:00','2026-07-08 13:08:06','2026-07-09 07:49:23'),(2,'Strain-Induced Band-Gap Modulation in Carbon Nanotubes','strain-induced-band-gap-modulation-in-carbon-nanotubes','The electronic band gap of single-walled carbon nanotubes changes periodically under axial strain. I summarize the results we obtained with tight-binding molecular dynamics simulations.','<p>Single-walled carbon nanotubes (SWCNTs) are defined by the chirality vector $(n,m)$. The condition required for semiconducting behavior is:</p>\n$$ (n - m) \\bmod 3 \\neq 0 $$\n\n<h3>Band gap under strain</h3>\n<p>When axial strain $\\varepsilon$ is applied, the band gap $E_g$ exhibits a nonlinear, sawtooth behavior:</p>\n$$ \\frac{dE_g}{d\\varepsilon} = \\operatorname{sgn}(2p + 1)\\, 3 t_0 \\left(1 + \\nu\\right)\\cos 3\\eta $$\n<p>Here $t_0 \\approx 2.7\\ \\text{eV}$ is the nearest-neighbor hopping energy, $\\nu$ the Poisson ratio, $\\eta$ the chiral angle, and $p = (n-m) \\bmod 3$.</p>\n\n<h3>Tight-binding molecular dynamics</h3>\n<p>In our simulations the total energy is written as the sum of electronic and repulsive contributions:</p>\n$$ E_{\\text{tot}} = \\sum_{i}^{\\text{occ}} \\epsilon_i + \\frac{1}{2}\\sum_{i \\neq j} V_{\\text{rep}}(r_{ij}) $$\n\n<p>The lower bound we obtained for the bond-breaking strain of defect-free nanotubes was consistent with the experimental values in the literature. In the presence of vacancy defects, both thermal stability and breaking strain drop noticeably.</p>\n\n<blockquote>\n  <p>A single-atom vacancy reduces the breaking strain of a $(10,10)$ nanotube by roughly 20%.</p>\n</blockquote>\n\n<h3>Predicting strain energy with machine learning</h3>\n<p>Because simulations are expensive, we trained regression models that predict the strain energy from the $(n, m, \\varepsilon)$ inputs. The mean squared error obtained with a generalized regression neural network (GRNN):</p>\n$$ \\mathrm{MSE} = \\frac{1}{N}\\sum_{k=1}^{N} \\left( E_{\\text{strain}}^{(k)} - \\hat{E}_{\\text{strain}}^{(k)} \\right)^2 $$\n<p>Details of the ANFIS vs. GRNN comparison appear in our <em>Electric Power Components and Systems</em> (2023) paper.</p>',NULL,'published',0,'2026-03-02 09:30:00','2026-07-08 13:08:06','2026-07-09 07:49:23'),(3,'GPU-Accelerated Image Processing: CPU vs CUDA in OpenCV','gpu-accelerated-image-processing-cpu-vs-cuda-in-opencv','The GPU does not always win in image processing. A measurement-based discussion of Amdahl\'s law, memory transfer cost and the image-size threshold.','<p>The clearest measure showing that GPU acceleration is not a magic bullet is <strong>Amdahl\'s law</strong>. If the parallelizable fraction of a program is $P$ and the number of processors is $N$, the maximum achievable speedup is:</p>\n$$ S(N) = \\frac{1}{(1 - P) + \\dfrac{P}{N}} \\quad \\xrightarrow{\\;N \\to \\infty\\;} \\quad \\frac{1}{1 - P} $$\n\n<h3>Memory transfer cannot be ignored</h3>\n<p>Total GPU time is not just the kernel time:</p>\n$$ T_{\\text{GPU}} = T_{H \\to D} + T_{\\text{kernel}} + T_{D \\to H} $$\n<p>For small images the $T_{H \\to D} + T_{D \\to H}$ term dominates and the CPU version beats the GPU. In our measurements the break-even point was around $512 \\times 512$ pixels for a typical filtering operation.</p>\n\n<h3>When to use the GPU?</h3>\n<ul>\n  <li><strong>Worth it:</strong> large images, per-pixel independent computation (convolution, thresholding, color conversion), several sequential operations (transfer once, chain on the GPU).</li>\n  <li><strong>Not worth it:</strong> small images, data-dependent branching, one-off lightweight operations.</li>\n</ul>\n\n<h3>Benchmark code</h3>\n<pre><code>import cv2, time\nimg = cv2.imread(\"test.png\")\n\nt0 = time.perf_counter()\ncpu = cv2.GaussianBlur(img, (31, 31), 0)\nt_cpu = time.perf_counter() - t0\n\ngpu_mat = cv2.cuda_GpuMat()\nt0 = time.perf_counter()\ngpu_mat.upload(img)                      # H -> D\nflt = cv2.cuda.createGaussianFilter(cv2.CV_8UC3, cv2.CV_8UC3, (31, 31), 0)\nres = flt.apply(gpu_mat)\nout = res.download()                     # D -> H\nt_gpu = time.perf_counter() - t0\n\nprint(f\"CPU: {t_cpu*1000:.2f} ms | GPU: {t_gpu*1000:.2f} ms\")\n</code></pre>\n\n<p>A detailed version of these findings appears in the paper <em>&ldquo;Performance comparison between OpenCV built-in CPU and GPU functions on image processing operations&rdquo;</em> co-authored with Batuhan Hangün.</p>',NULL,'published',0,'2026-01-14 14:00:00','2026-07-08 13:08:06','2026-07-09 07:49:23');
/*!40000 ALTER TABLE `posts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `publications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `publications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `type` enum('article','inproceedings','incollection','book','thesis','techreport','misc') NOT NULL DEFAULT 'article',
  `bibtex_key` varchar(190) NOT NULL,
  `raw_bibtex` text DEFAULT NULL,
  `title` varchar(500) NOT NULL,
  `authors` varchar(900) NOT NULL DEFAULT '' COMMENT 'Noktalı virgülle ayrılmış tam adlar',
  `journal` varchar(300) NOT NULL DEFAULT '',
  `booktitle` varchar(300) NOT NULL DEFAULT '',
  `publisher` varchar(220) NOT NULL DEFAULT '',
  `address` varchar(160) NOT NULL DEFAULT '',
  `year` smallint(5) unsigned DEFAULT NULL,
  `volume` varchar(40) NOT NULL DEFAULT '',
  `number` varchar(40) NOT NULL DEFAULT '',
  `pages` varchar(60) NOT NULL DEFAULT '',
  `doi` varchar(190) NOT NULL DEFAULT '',
  `url` varchar(500) NOT NULL DEFAULT '',
  `month` varchar(24) NOT NULL DEFAULT '',
  `sort_order` smallint(6) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pub_bibtex_key` (`bibtex_key`),
  KEY `ix_pub_year` (`year`),
  KEY `ix_pub_type_year` (`type`,`year`)
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `publications` WRITE;
/*!40000 ALTER TABLE `publications` DISABLE KEYS */;
INSERT INTO `publications` VALUES (1,'article','kayisli2023strain',NULL,'Strain Energy Prediction of Single Wall Carbon Nanotubes Using General Regression Neural Network and Adaptive Neuro-Fuzzy Inference System','Korhan Kayışlı; Önder Eyecioğlu; Murat Beken','Electric Power Components and Systems','','','',2023,'','','1–11','','','',0,'2026-07-08 13:08:06'),(2,'article','eyecioglu2022acconductivity',NULL,'Machine learning models for estimating the AC conductivity mechanism of Edirne Küfeki stone reinforced Polypyrrole composites','Önder Eyecioğlu','Journal of Applied Polymer Science','','','',2022,'139','21','52194','','','',0,'2026-07-08 13:08:06'),(3,'article','beken2022actionpotential',NULL,'Simulation of action potential and wake trigger processes in MATLAB environment','Murat Beken; Önder Eyecioğlu; Batuhan Hangün; Nursaç Kurt','International Journal of Engineering Science and Application','','','',2022,'6','1','29–37','','','',0,'2026-07-08 13:08:06'),(4,'article','beken2022oil',NULL,'Prediction of Oil Consumption and Oil Access of Countries in The European Union Region with Machine Learning','Murat Beken; Önder Eyecioğlu; Nursaç Hangün','International Journal of Smart Grid - ijSmartGrid','','','',2022,'6','3','83–87','','','',0,'2026-07-08 13:08:06'),(5,'article','eyecioglu2022ppy',NULL,'Application of Supervised Machine Learning Regression Algorithm to Prediction of Dielectric Properties of PPy Küfeki Stone Composites for Energy Implementations','Önder Eyecioğlu; Yaşar Karabul; Mehmet Kılıç; Zeynep Güven Özdemir','Gazi University Journal of Science','','','',2022,'35','1','235–254','','','',0,'2026-07-08 13:08:06'),(6,'article','eyecioglu2021basalt',NULL,'Comparison of Machine Learning Models for Estimation of Dielectric Properties of Basalt / PANI Composites','Önder Eyecioğlu','European Journal of Science and Technology','','','',2021,'23','','817–826','','','',0,'2026-07-08 13:08:06'),(7,'article','kilic2020grsa',NULL,'GRSA prediction of dielectric parameters of DYPE PANI composite films as a function of temperature and PANI doping concentration','Mehmet Kılıç; Önder Eyecioğlu; Zeynep Güven Özdemir; Ümit Alkan','Gazi Üniversitesi Mühendislik-Mimarlık Fakültesi Dergisi','','','',2020,'35','2','1077–1087','','','',0,'2026-07-08 13:08:06'),(8,'article','toker2019mcnp',NULL,'Radiation interaction parameters for blood samples of breast cancer patients: an MCNP study','Ozan Toker; Mustafa Çağlar; Ersoy Öz; Sezgin Bakırdere; Ömer Topdağı; Önder Eyecioğlu; Orhan İçelli','Radiation and Environmental Biophysics','','','',2019,'58','4','531–537','','','',0,'2026-07-08 13:08:06'),(9,'article','eyecioglu2019bxcom',NULL,'BXCOM: a software for computation of radiation sensing','Önder Eyecioğlu; A. M. El-Khayatt; Yaşar Karabul; Mustafa Çağlar; Ozan Toker; Orhan İçelli','Radiation Effects and Defects in Solids','','','',2019,'174','','1–13','','','',0,'2026-07-08 13:08:06'),(10,'article','toker2019icpms',NULL,'Determination of Se, Cr, Mn, Zn, Co, Na and K in Blood Samples of Breast Cancer Patients to Investigate Their Variation Using ICP-MS and ICP-OES','Ozan Toker; Ömer Topdağı; Sezgin Bakırdere; Ertuğrul Osman Bursalıoğlu; Önder Eyecioğlu; Yaşar Karabul; Mustafa Çağlar; Orhan İçelli','Atomic Spectroscopy','','','',2019,'40','1','11–16','','','',0,'2026-07-08 13:08:06'),(11,'article','topdagi2018nak',NULL,'Correlation between Na/K ratio and electron densities in blood samples of breast cancer patients','Ömer Topdağı; Ozan Toker; Sezgin Bakırdere; Ertuğrul Osman Bursalıoğlu; Ersoy Öz; Önder Eyecioğlu; Mustafa Demir; Orhan İçelli','BioMetals','','','',2018,'31','4','673–678','','','',0,'2026-07-08 13:08:06'),(12,'article','eyecioglu2018ppani',NULL,'Prediction of Dielectric Properties of Polypropylene Polyaniline Composite Films with Artificial Neural Network Model','Önder Eyecioğlu; Mehmet Kılıç; Zeynep Güven Özdemir','Gazi University Journal of Science, Part C: Design and Technology','','','',2018,'6','4','787–802','','','',0,'2026-07-08 13:08:06'),(13,'article','eyecioglu2017zxcomcompat',NULL,'A study on compatibility of experimental effective atomic numbers with those predicted by ZXCOM','Önder Eyecioğlu; A. M. El-Khayatt; Yaşar Karabul; Orhan İçelli','Nuclear Science and Techniques','','','',2017,'28','5','63–71','','','',0,'2026-07-08 13:08:06'),(14,'article','dereli2017vacancy',NULL,'Vacancy Induced Energy Band Gap Changes of Semiconducting Zigzag Single Walled Carbon Nanotubes','Gülay Dereli; Önder Eyecioğlu; Banu Süngü Mısırlıoğlu','Advances in Electrical and Computer Engineering','','','',2017,'17','3','11–18','','','',0,'2026-07-08 13:08:06'),(15,'article','hangun2017opencv',NULL,'Performance comparison between OpenCV built-in CPU and GPU functions on image processing operations','Batuhan Hangün; Önder Eyecioğlu','International Journal of Engineering Science and Application','','','',2017,'1','2','34–41','','','',0,'2026-07-08 13:08:06'),(16,'article','eyecioglu2016zxcom',NULL,'ZXCOM: a software for computation of radiation sensing attributes','Önder Eyecioğlu; Yaşar Karabul; Orhan İçelli; A. M. El-Khayatt','Radiation Effects and Defects in Solids','','','',2016,'171','','965–977','','','',0,'2026-07-08 13:08:06'),(17,'article','eyecioglu2016annbasalt',NULL,'Artificial Neural Networks Study on Prediction of Dielectric Permittivity of Basalt PANI Composites','Önder Eyecioğlu; Mehmet Kılıç; Yaşar Karabul; Ümit Alkan; Orhan İçelli','International Journal of Engineering Technologies (IJET)','','','',2016,'2','2','42','','','',0,'2026-07-08 13:08:06'),(18,'article','karabul2015eabf',NULL,'Computation of EABF and EBF for basalt rock samples','Yaşar Karabul; Lidya Susam; Orhan İçelli; Önder Eyecioğlu','Nuclear Instruments and Methods in Physics Research Section A: Accelerators, Spectrometers, Detectors and Associated Equipment','','','',2015,'797','','29–36','','','',0,'2026-07-08 13:08:06'),(19,'article','dereli2015strain',NULL,'Strain modulated band gaps of semiconducting zigzag single walled carbon nanotubes','Gülay Dereli; Önder Eyecioğlu; Banu Süngü Mısırlıoğlu','Journal of Optoelectronics and Advanced Materials','','','',2015,'17','','918–924','','','',0,'2026-07-08 13:08:06'),(20,'article','dereli2013bondbreaking',NULL,'A new lower limit for the bond breaking strains of defect-free carbon nanotubes: Tight binding MD simulation study','Gülay Dereli; Banu Süngü Mısırlıoğlu; Önder Eyecioğlu; Necati Vardar','Computational Materials Science','','','',2013,'69','','234–242','','','',0,'2026-07-08 13:08:06'),(21,'article','dereli2010vacancy',NULL,'Vacancy Effect on the Thermal and Tensile Stability of (10,10) Single Walled Carbon Nanotube','Gülay Dereli; Banu Süngü Mısırlıoğlu; Önder Eyecioğlu','Balkan Physics Letters','','','',2010,'18','','171–179','','','',0,'2026-07-08 13:08:06'),(22,'inproceedings','hangun2025qsar',NULL,'A Hybrid Classical-Quantum Model for QSAR-Based Biodegradability Prediction','Batuhan Hangün; Oğuz Altun; Önder Eyecioğlu','','2025 IEEE High Performance Extreme Computing Conference (HPEC)','','Waltham, MA, USA',2025,'','','1–6','10.1109/HPEC67600.2025.11196555','','',0,'2026-07-08 13:08:06'),(23,'inproceedings','hangun2025transfer',NULL,'A Classical-Quantum Transfer Learning Model for Disturbance Detection in Power Systems','Batuhan Hangün; Emine Akpınar; Oğuz Altun; Önder Eyecioğlu','','2025 13th International Conference on Smart Grid (icSmartGrid)','','',2025,'','','700–705','10.1109/icSmartGrid66138.2025.11071818','','',0,'2026-07-08 13:08:06'),(24,'inproceedings','senturk2025clustering',NULL,'Clustering Analysis for Stability Prediction in Smart Grid Systems','Ümit Şentürk; Önder Eyecioğlu','','2025 13th International Conference on Smart Grid (icSmartGrid)','','',2025,'','','713–717','10.1109/icSmartGrid66138.2025.11071813','','',0,'2026-07-08 13:08:06'),(25,'inproceedings','akpinar2025braintumor',NULL,'Quantum-Enhanced Classification of Brain Tumors Using DNA Microarray Gene Expression Profiles','Emine Akpınar; Batuhan Hangün; Murat Oduncuoğlu; Oğuz Altun; Önder Eyecioğlu; Zeynel Yalçın','','IEEE Computer Society Annual Symposium on VLSI (ISVLSI)','','',2025,'','','763–768','10.1109/ISVLSI65124.2025.11130207','','',0,'2026-07-08 13:08:06'),(26,'inproceedings','hangun2025qnn',NULL,'Comparative Analysis of QNN Architectures for Wind Power Prediction: Feature Maps and Ansatz Configurations','Batuhan Hangün; Emine Akpınar; Oğuz Altun; Önder Eyecioğlu','','IEEE Computer Society Annual Symposium on VLSI (ISVLSI)','','',2025,'','','744–749','10.1109/ISVLSI65124.2025.11130210','','',0,'2026-07-08 13:08:06'),(27,'inproceedings','hangun2024offshore',NULL,'A Hybrid Quantum-Classical Machine Learning Approach to Offshore Wind Farm Power Forecasting','Batuhan Hangün; Emine Akpınar; Murat Oduncuoğlu; Oğuz Altun; Önder Eyecioğlu','','2024 13th International Conference on Renewable Energy Research and Applications (ICRERA)','','',2024,'','','1105–1110','10.1109/ICRERA62673.2024.10815339','','',0,'2026-07-08 13:08:06'),(28,'inproceedings','hangun2024smartgrid',NULL,'Quantum Computing Approach to Smart Grid Stability Forecasting','Batuhan Hangün; Önder Eyecioğlu; Oğuz Altun','','2024 12th International Conference on Smart Grid (icSmartGrid)','','',2024,'','','','10.1109/icSmartGrid61824.2024.10578114','','',0,'2026-07-08 13:08:06'),(29,'inproceedings','hangun2022energytrends',NULL,'Investigating the Energy Production Trends of Countries and Its Relationship Between Economic Development','Batuhan Hangün; Önder Eyecioğlu; Murat Beken','','2022 11th International Conference on Renewable Energy Research and Application (ICRERA)','','',2022,'','','','','','',0,'2026-07-08 13:08:06'),(30,'inproceedings','hangun2022stability',NULL,'Forecasting the Stability of A 4-node Architecture Smart Grid Using Machine Learning','Batuhan Hangün; Önder Eyecioğlu; Murat Beken','','2022 10th International Conference on Smart Grid (icSmartGrid)','','',2022,'','','','','','',0,'2026-07-08 13:08:06'),(31,'inproceedings','beken2022gnp',NULL,'Estimating the Effect of Renewable Energy Policies on the Republic of Turkey\'s Gross National Product by using Artificial Intelligence','Murat Beken; Nursaç Kurt; Önder Eyecioğlu','','2022 11th International Conference on Renewable Energy Research and Application (ICRERA)','','',2022,'','','','','','',0,'2026-07-08 13:08:06'),(32,'inproceedings','senturk2022electricity',NULL,'Electricity Consumption Forecast using Machine Learning Regression Models in Turkey','Ümit Şentürk; Murat Beken; Önder Eyecioğlu','','2022 11th International Conference on Renewable Energy Research and Application (ICRERA)','','',2022,'','','','','','',0,'2026-07-08 13:08:06'),(33,'inproceedings','ozturk2021snow',NULL,'Detecting Snow Layer on Solar Panels using Deep Learning','Oktay Öztürk; Batuhan Hangün; Önder Eyecioğlu','','2021 10th International Conference on Renewable Energy Research and Application (ICRERA)','','',2021,'','','','','','',0,'2026-07-08 13:08:06'),(34,'inproceedings','beken2019classification',NULL,'Classification of Turkey among European Countries by Years in Terms of Energy Efficiency, Total Renewable Energy, Energy Consumption, Greenhouse Gas Emission and Energy Import Dependency by Using Machine Learning','Murat Beken; Batuhan Hangün; Önder Eyecioğlu','','2019 8th International Conference on Renewable Energy Research and Applications (ICRERA)','','',2019,'','','','','','',0,'2026-07-08 13:08:06'),(35,'inproceedings','eyecioglu2019windturbine',NULL,'Performance comparison of different machine learning algorithms on the prediction of wind turbine power generation','Önder Eyecioğlu; Batuhan Hangün; Korhan Kayışlı; Mehmet Yeşilbudak','','2019 8th International Conference on Renewable Energy Research and Applications (ICRERA)','','Brasov, Romania',2019,'','','922–926','','','',0,'2026-07-08 13:08:06'),(36,'inproceedings','ari2019permittivity',NULL,'Artificial Neural Network Study for the Estimation of the Components of Complex Permittivity of Polypyrrole Limestone Composites','Abdullah Musab Arı; Önder Eyecioğlu; Mehmet Kılıç; Yaşar Karabul; Zeynep Güven Özdemir','','Balkan 1st International Applied Sciences Congress','','',2019,'','','','','','',0,'2026-07-08 13:08:06'),(37,'inproceedings','beken2018anfis',NULL,'The ANFIS as a Prediction Method of Efficiency of PV Cells','Murat Beken; Korhan Kayışlı; Önder Eyecioğlu; Özlem Yağcı; Orhan İçelli','','2018 7th International Conference on Renewable Energy Research and Applications (ICRERA)','','',2018,'','','','','','',0,'2026-07-08 13:08:06'),(38,'inproceedings','eyecioglu2018pedot',NULL,'Effect of Boric Acid Doped PEDOT:PSS Layer on the Photovoltaic Parameters of P3HT:PCBM Based PV Cell','Önder Eyecioğlu; Murat Beken; Özlem Yağcı; Orhan İçelli','','2018 7th International Conference on Renewable Energy Research and Applications (ICRERA)','','',2018,'','','','','','',0,'2026-07-08 13:08:06'),(39,'inproceedings','toker2018breastcancer',NULL,'Prediction of Breast Cancer Pattern Using Artificial Neural Network Algorithms','Ozan Toker; Selçuk Alp; Ömer Topdağı; Önder Eyecioğlu; Murat Beken; Ersoy Öz; Orhan İçelli','','Theoretical and Experimental Studies in Nuclear Applications and Technology','','',2018,'','','','','','',0,'2026-07-08 13:08:06'),(40,'article','eyecioglu2026qlidnet',NULL,'QLID-Net: A Hybrid Quantum-Classical Neural Network for Robust and Data-Efficient Smart Grid Load Identification','Önder Eyecioğlu; Batuhan Hangün; Oğuz Altun','IEEE Access','','','',2026,'14','','32118–32133','10.1109/ACCESS.2026.3668295','','',0,'2026-07-08 13:08:06'),(41,'inproceedings','senturk2025evcharging',NULL,'Unsupervised Clustering Approaches to Analyze Electric Vehicle Charging Behavior for Smart Grid Integration','Ümit Şentürk; Önder Eyecioğlu','','2025 14th International Conference on Renewable Energy Research and Applications (ICRERA)','','',2025,'','','1917–1925','10.1109/ICRERA66237.2025.11283712','','',0,'2026-07-08 13:08:06');
/*!40000 ALTER TABLE `publications` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(64) NOT NULL,
  `setting_value` text NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_settings_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES (1,'site_title','Önder Eyecioğlu'),(2,'owner_name','Önder Eyecioğlu'),(3,'owner_title','Assoc. Prof.'),(4,'owner_role','Computer Engineering · Quantum Computing · Machine Learning'),(5,'tagline','I conduct research in quantum computing, deep learning and high-performance computing.'),(6,'university','Bolu Abant Izzet Baysal University'),(7,'faculty','Faculty of Engineering'),(8,'department','Department of Computer Engineering'),(9,'office','Faculty of Engineering, Gölköy Campus, 14030 Bolu, Türkiye'),(10,'email','oeyeci@gmail.com'),(11,'phone','+90 505 678 11 03'),(12,'orcid','https://orcid.org/0000-0002-9735-5697'),(13,'scholar','https://scholar.google.com/citations?hl=en&user=pUSiPdwAAAAJ'),(14,'linkedin','https://www.linkedin.com/in/onder-eyecioglu-6628373b/'),(15,'researchgate',''),(16,'github','https://github.com/oeyeci'),(17,'cv_url',''),(18,'map_embed','https://maps.google.com/maps?q=Bolu%20Abant%20Izzet%20Baysal%20Universitesi%20Muhendislik%20Fakultesi&t=&z=15&ie=UTF8&iwloc=&output=embed'),(19,'meta_description','Assoc. Prof. Önder Eyecioğlu — Department of Computer Engineering, Bolu Abant Izzet Baysal University. Academic work on quantum computing, quantum machine learning, deep learning and parallel computing.'),(20,'contact_intro','Feel free to get in touch for research collaborations, graduate supervision and invited talks.'),(21,'footer_note','This site was created to share academic work.');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `skill_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `skill_categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `icon` varchar(60) NOT NULL DEFAULT '',
  `display_as` enum('bar','tag','donut') NOT NULL DEFAULT 'bar',
  `sort_order` smallint(6) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `ix_skillcat_sort` (`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `skill_categories` WRITE;
/*!40000 ALTER TABLE `skill_categories` DISABLE KEYS */;
INSERT INTO `skill_categories` VALUES (1,'Programming Languages','code','bar',1),(2,'Parallel and High-Performance Computing','cpu','bar',2),(3,'Tools and Technologies','tool','bar',3),(4,'Research Expertise','atom','tag',4);
/*!40000 ALTER TABLE `skill_categories` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `skills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `skills` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` int(10) unsigned NOT NULL,
  `name` varchar(120) NOT NULL,
  `level` tinyint(3) unsigned NOT NULL DEFAULT 0 COMMENT '0-100',
  `sort_order` smallint(6) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `ix_skills_cat` (`category_id`,`sort_order`),
  CONSTRAINT `fk_skills_category` FOREIGN KEY (`category_id`) REFERENCES `skill_categories` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `skills` WRITE;
/*!40000 ALTER TABLE `skills` DISABLE KEYS */;
INSERT INTO `skills` VALUES (1,1,'Python (NumPy, Pandas, Scikit-learn)',95,1),(2,1,'C / C++',90,2),(3,1,'MATLAB',85,3),(4,1,'Java',72,4),(5,1,'PHP',75,5),(6,1,'Fortran',70,6),(7,1,'.NET',65,7),(8,2,'CUDA',88,1),(9,2,'OpenMP',85,2),(10,2,'MPI',82,3),(11,2,'Parallel Programming',90,4),(12,2,'Bash Scripting',85,5),(13,3,'Linux System Administration',95,1),(14,3,'LaTeX (Overleaf, TeXstudio)',90,2),(15,3,'Git',85,3),(16,3,'Microsoft Office',80,4),(17,4,'Quantum Computing',0,1),(18,4,'Quantum Machine Learning',0,2),(19,4,'Deep Learning',0,3),(20,4,'Machine Learning',0,4),(21,4,'Nanotechnology',0,5),(22,4,'Computational Physics',0,6),(23,4,'Image Processing',0,7),(24,4,'Smart Grids',0,8);
/*!40000 ALTER TABLE `skills` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

