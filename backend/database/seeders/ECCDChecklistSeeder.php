<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\EccdChecklistItem;

class ECCDChecklistSeeder extends Seeder
{
    public function run(): void
    {
        // Item names and Material/Procedure text as printed on the official Child's Record 2 (first printing, January 2004).
        // Each line of the form's Material/Procedure column is its own line here; the assessment pages show them with nl2br.
        // Only punctuation slips are fixed (stray spaces, an unmatched quote, missing final periods).
        $checklist = [

            ['domain' => 'gross_motor', 'activity' => 'Climbs on chair or other elevated piece of furniture like a bed without help', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'gross_motor', 'activity' => 'Walks backwards', 'materials_and_procedure' => "MATERIAL: toy\nPROCEDURE: Ask the child to walk backwards by demonstrating this. Credit if the child is able to walk backwards without falling and holding on to anything. Parental report will suffice."],
            ['domain' => 'gross_motor', 'activity' => 'Runs without tripping or falling', 'materials_and_procedure' => "MATERIAL: ball\nPROCEDURE: Encourage the child to run by rolling a ball across the floor. Credit if the child can run fast and smoothly without tripping or falling."],
            ['domain' => 'gross_motor', 'activity' => 'Walks down stairs, two feet on each step, with one hand held', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'gross_motor', 'activity' => 'Walks upstairs holding onto a handrail, two feet on each step', 'materials_and_procedure' => "MATERIAL: toy\nPROCEDURE: Place a toy in the middle of the step and ask the child to walk up the stairs to get the toy. Credit if the child walks up the stairs using the handrail or wall for support and places both feet on each step before stepping on the next one. Parental report will suffice."],
            ['domain' => 'gross_motor', 'activity' => 'Walks upstairs with alternate feet without holding onto a handrail', 'materials_and_procedure' => "MATERIAL: toy\nPROCEDURE: Place a toy in the middle of the step and ask the child to walk upstairs to get the toy. Credit if the child walks upstairs, alternating his feet as he steps on each successive step without holding on to the handrail or wall for support. Parental report will suffice."],
            ['domain' => 'gross_motor', 'activity' => 'Walks downstairs with alternate feet without holding onto a handrail', 'materials_and_procedure' => "MATERIALS: toy\nPROCEDURE: Place a toy in the middle of the step and ask the child to walk downstairs to get the toy. Credit if the child walks downstairs, alternating his feet as he steps on each successive step without holding onto the handrail or wall for support. Do not give credit if the child places both feet on the step or uses the handrail or wall for support.\nParental report will suffice."],
            ['domain' => 'gross_motor', 'activity' => 'Moves body part as directed', 'materials_and_procedure' => 'PROCEDURE: Ask the child to raise both arms.'],
            ['domain' => 'gross_motor', 'activity' => 'Jumps up', 'materials_and_procedure' => 'This must be elicited by the interviewer.'],
            ['domain' => 'gross_motor', 'activity' => 'Throws ball overhead with direction', 'materials_and_procedure' => "MATERIAL: ball\nPROCEDURE: Give the child the ball and stand at least 3 feet away from him. Ask the child to throw the ball to you using an overhand throw. You may show the child how to do it. Credit if the child throws the ball within your arm’s reach between your knees and head using an overhand throw and not sideways or underhand."],
            ['domain' => 'gross_motor', 'activity' => 'Hops one to three steps on preferred foot', 'materials_and_procedure' => 'PROCEDURE: Ask the child to lift his foot and hop at least three times on his preferred foot. Credit if the child is able to hop at least three times on his preferred foot without holding on to anything.'],
            ['domain' => 'gross_motor', 'activity' => 'Jumps and turns', 'materials_and_procedure' => 'PROCEDURE: Ask the child to jump while making a half-turn. Credit if the child is able to do this without tripping or falling.'],
            ['domain' => 'gross_motor', 'activity' => 'Dances patterns/joins group movement activities', 'materials_and_procedure' => 'Parental report will suffice.'],

            ['domain' => 'fine_motor', 'activity' => 'Uses all five fingers to get food/toys placed on a flat surface', 'materials_and_procedure' => "MATERIAL: small toy/object\nPROCEDURE: Seat the child on the parent’s lap with his elbows at level with the tabletop and his hands on the table or flat surface. Drop a small toy in front of him and attract his attention by pointing to the toy or tapping the table/flat surface. Credit if the child picks up the toy, using all five fingers as if raking."],
            ['domain' => 'fine_motor', 'activity' => 'Picks up objects with thumb and index finger', 'materials_and_procedure' => "MATERIAL: any small toy or food\nPROCEDURE: Place a toy/food in front of the child and within his reach. Attract his attention by tapping near the toy/food. Credit if the child uses the tips of his thumb and index or forefinger to pick up the toy/food."],
            ['domain' => 'fine_motor', 'activity' => 'Displays a definite hand preference', 'materials_and_procedure' => "MATERIAL: toy\nPROCEDURE: Place the toy directly in front of the child at midline (not to his left or his right) and ask him to reach for this. Credit if he uses the same hand two out of three times. Parental report will suffice."],
            ['domain' => 'fine_motor', 'activity' => 'Puts small objects in/out of containers', 'materials_and_procedure' => "MATERIALS: small objects, container\nThis must be elicited by the interviewer."],
            ['domain' => 'fine_motor', 'activity' => 'Holds crayon with all the fingers of his hand making a fist (i.e., palmar grasp)', 'materials_and_procedure' => "MATERIAL: crayon\nPROCEDURE: Present the child with a crayon and have him get this. Credit if he holds it by wrapping all five fingers around as if making a fist. Automatically credit this item if he uses the tips of all five fingers or his thumb, index, and middle fingers.\nThis must be elicited by the interviewer."],
            ['domain' => 'fine_motor', 'activity' => 'Unscrews the lid of a container or unwraps food', 'materials_and_procedure' => "MATERIALS: container with screw-on top or wrapped candy.\nThis must be elicited by the interviewer."],
            ['domain' => 'fine_motor', 'activity' => 'Scribbles spontaneously', 'materials_and_procedure' => "MATERIALS: paper, pencil/crayon\nPROCEDURE: Place a paper and pencil/crayon on the table or flat surface and ask the child to draw anything he wants without showing him what to do. Credit if the child uses the tips of his thumb and any of his other fingertips to grasp the pencil/crayon and makes purposeful marks on the paper (not accidental marks)."],
            ['domain' => 'fine_motor', 'activity' => 'Scribbles vertical and horizontal lines', 'materials_and_procedure' => "MATERIALS: paper, pencil/crayon\nPROCEDURE: Place a piece paper and pencil/crayon on the table or flat surface and ask the child to draw vertical and horizontal lines after you have demonstrated these to him. Credit if the child produces a vertical or horizontal line that is at least 2 inches long and does not deviate or vary from your vertical line by more than 30 degrees. The lines may be wavy but not broken."],
            ['domain' => 'fine_motor', 'activity' => 'Draws circle purposefully', 'materials_and_procedure' => "MATERIALS: paper, pencil/crayon\nPROCEDURE: Place a paper and pencil/crayon on the table or flat surface and ask the child to draw a circle or a ball after you have demonstrated it to him. Credit if the child produces any curve that is closed or nearly closed. Continuous spiral motions are not credited."],
            ['domain' => 'fine_motor', 'activity' => 'Draws a human figure (head, eyes, trunk, arms, hands/fingers)', 'materials_and_procedure' => "MATERIALS: paper, pencil\nPROCEDURE: Give the child a pencil and a paper and ask him to draw a picture of a person. Credit if the child has drawn three or more body parts. A pair is considered one part (eyes, ears, arms, hands, legs, and feet) and must be drawn in pairs to get full credit unless the drawing is in profile."],
            ['domain' => 'fine_motor', 'activity' => 'Draws a house using geometric forms', 'materials_and_procedure' => "MATERIALS: paper, pencil\nPROCEDURE: Give the child a pencil and paper and ask him to draw a picture of a house. Credit if the child has drawn at least the roof, main frame, and a door or window."],

            ['domain' => 'self_help', 'activity' => 'Feeds self with finger food (e.g. biscuits, bread) using fingers', 'materials_and_procedure' => "MATERIALS: bread, biscuits\nThis must be elicited by the interviewer."],
            ['domain' => 'self_help', 'activity' => 'Feeds self using fingers to eat rice/viands with spillage', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'self_help', 'activity' => 'Feeds self using spoon with spillage', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'self_help', 'activity' => 'Feeds self using fingers without spillage', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'self_help', 'activity' => 'Feeds self using spoon without spillage', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'self_help', 'activity' => 'Eats without need for spoonfeeding during any meal', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'self_help', 'activity' => 'Helps hold cup for drinking', 'materials_and_procedure' => 'Note: The cup should not have a lid or spout.'],
            ['domain' => 'self_help', 'activity' => 'Drinks from cup with spillage', 'materials_and_procedure' => 'Ask the caregiver if the child can drink from a cup/glass with some spillage. The cup should not have a lid or spout.'],
            ['domain' => 'self_help', 'activity' => 'Drinks from cup unassisted', 'materials_and_procedure' => "MATERIALS: drinking cup, water\nThis must be elicited by the interviewer."],
            ['domain' => 'self_help', 'activity' => 'Gets drink for self unassisted', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'self_help', 'activity' => 'Pours from pitcher without spillage', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'self_help', 'activity' => 'Prepares own food/snack', 'materials_and_procedure' => 'Ask the caregiver if the child can prepare his own snack without help except for getting items that are hard to reach (e.g., bowl spoon).'],
            ['domain' => 'self_help', 'activity' => 'Prepares meals for younger siblings/family members when no adult is around', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'self_help', 'activity' => 'Participates when being dressed (e.g., raises arms or lifts leg)', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'self_help', 'activity' => 'Pulls down gartered short pants', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'self_help', 'activity' => 'Removes sando', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'self_help', 'activity' => 'Dresses without assistance except for buttons and tying', 'materials_and_procedure' => "Material: small shirt w/button and shoestring\nParental report will suffice."],
            ['domain' => 'self_help', 'activity' => 'Dresses without assistance including buttons and tying', 'materials_and_procedure' => 'PROCEDURE: Have the child demonstrate how to button and tie to credit this item.'],
            ['domain' => 'self_help', 'activity' => 'Informs the adult only after he has already urinated (peed) or moved his bowels (poohed) in his underpants', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'self_help', 'activity' => 'Informs the adult of need to urinate (pee) or move bowels (pooh-pooh) so he can be brought to a designated place (e.g., comfort room)', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'self_help', 'activity' => 'Goes to the designated place to urinate (pee) or move bowels (pooh) but sometimes still does this in his underpants', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'self_help', 'activity' => 'Goes to the designated place to urinate (pee) or move bowels (pooh) and never does this in his underpants/wear anymore', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'self_help', 'activity' => 'Wipes/cleans self after a bowel movement (pooh)', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'self_help', 'activity' => 'Participates when bathing (e.g., rubbing arms with soap)', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'self_help', 'activity' => 'Washes and dries hands without any help', 'materials_and_procedure' => 'Ask the caregiver if the child can wash and dry his hands without any help or supervision except to turn on/off faucets that are out of reach.'],
            ['domain' => 'self_help', 'activity' => 'Washes face without any help', 'materials_and_procedure' => 'Ask the caregiver if the child can wash and dry his face without any help or supervision except to turn on/off faucets that are out of reach.'],
            ['domain' => 'self_help', 'activity' => 'Bathes without any help', 'materials_and_procedure' => 'Parental report will suffice.'],

            ['domain' => 'receptive_language', 'activity' => 'Points to a family member when asked to do so', 'materials_and_procedure' => 'PROCEDURE: Ask the child to point to his mother/caregiver. Credit if he does so.'],
            ['domain' => 'receptive_language', 'activity' => 'Points to five body parts on himself when asked to do so', 'materials_and_procedure' => 'PROCEDURE: Have the child point to his eyes, nose, mouth, hands and feet or other body part. Credit if he can point to all these.'],
            ['domain' => 'receptive_language', 'activity' => 'Points to five named pictured objects when asked to do so', 'materials_and_procedure' => "MATERIAL: picture book 1\nPROCEDURE: Show the child a picture book (one picture per page) and ask him to point to the picture by saying, “Where’s the ______?” Credit if the child can use his finger to point to at least five pictures."],
            ['domain' => 'receptive_language', 'activity' => 'Follows one-step instructions that include simple prepositions (e.g., in, on, under, etc.)', 'materials_and_procedure' => "MATERIAL: block/toy\nPROCEDURE: Ask the child to put a block/toy under the table; on the table; in the bag. Do not point or use gestures when giving the instructions. Credit if the child is able to follow at least one of the instructions."],
            ['domain' => 'receptive_language', 'activity' => 'Follows two-step instructions that include simple prepositions', 'materials_and_procedure' => "MATERIAL: block/toy\nPROCEDURE: Ask the child to get a block/toy from under the table and then place it on the table. Do not point or use gestures when giving the instruction. Credit if the child is able to follow."],

            ['domain' => 'expressive_language', 'activity' => 'Uses five to 20 recognizable words', 'materials_and_procedure' => 'PROCEDURE: Ask the caregiver if the child can clearly say five to six words aside from mama and papa. This will be the minimum number.'],
            ['domain' => 'expressive_language', 'activity' => 'Uses pronouns (e.g. I, me, ako, akin)', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'expressive_language', 'activity' => 'Uses two- to three-word verb-noun combinations (e.g., hingi gatas)', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'expressive_language', 'activity' => 'Names objects in pictures', 'materials_and_procedure' => "MATERIAL: picture book 2\nPROCEDURE: Show the child a picture book, point to an object in the book, then ask him to name it (e.g., “Ano ‘to?”). Credit if the child can say the correct name of at least four objects."],
            ['domain' => 'expressive_language', 'activity' => 'Speaks in grammatically correct two- to three-word sentences', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'expressive_language', 'activity' => 'Asks “what” questions', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'expressive_language', 'activity' => 'Asks “who” and “why” questions', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'expressive_language', 'activity' => 'Gives account of recent experiences (with prompting) in order of occurrence using past tense', 'materials_and_procedure' => 'PROCEDURE: Ask the caregiver if the child can recount recent experiences in correct sequence and using past tenses correctly. The caregiver can prompt him so he can complete what he is talking about (e.g., Tapos ano pang nangyari?). Parental report will suffice.'],

            ['domain' => 'cognitive', 'activity' => 'Looks in the direction of fallen object', 'materials_and_procedure' => "MATERIAL: spoon/ball\nPROCEDURE: With the child seated, get his attention and drop a spoon/ball in front of him. Then observe if his eyes look down as it falls. Credit if the child can bring his eyes and head down as the object falls."],
            ['domain' => 'cognitive', 'activity' => 'Looks for a partially hidden object', 'materials_and_procedure' => "MATERIALS: ball, small towel/cloth\nPROCEDURE: With the child facing you, partially hide a ball behind a small towel and observe if he will look for it and find it. Credit if the child pulls the towel and gets the hidden ball."],
            ['domain' => 'cognitive', 'activity' => 'Imitates behavior just seen a few minutes earlier', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'cognitive', 'activity' => 'Offers an object but will not release it', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'cognitive', 'activity' => 'Looks for a completely hidden object', 'materials_and_procedure' => "MATERIALS: ball, small towel/cloth\nPROCEDURE: With the child facing you, hide a ball completely under a small towel and observe if he will look under the towel. Credit if he looks under the towel and gets the hidden ball."],
            ['domain' => 'cognitive', 'activity' => 'Exhibits simple “pretend” play (feeds, put doll to sleep)', 'materials_and_procedure' => "MATERIALS: doll or toy car/block\nPROCEDURE: If the child is a girl, carry the doll and try to rock it to sleep. If the child is a boy, move the toy car/block back and forth. Credit if the child can imitate this."],
            ['domain' => 'cognitive', 'activity' => 'Matches objects', 'materials_and_procedure' => "MATERIALS: pairs of spoons, balls, blocks\nPROCEDURE: Place one spoon, one ball, and one block on the table. Give the child the other set of objects arranged in random order. Demonstrate a matching response (e.g., spoon to spoon) then return the objects to the child. Say, “Put each object on the one that is just like it.” Credit if the child can match the objects correctly."],
            ['domain' => 'cognitive', 'activity' => 'Matches two to three colors', 'materials_and_procedure' => "MATERIALS: Three pairs of crayons (blue, red, yellow)\nPROCEDURE: Place one crayon of each color on the table or flat surface. Give the child the other crayons arranged in random order. Demonstrate a matching response (e.g., red crayon with another red crayon) then return the crayons to the child. Say, “Put each crayon on the one that is just like it.” Credit if the child can match all colors correctly."],
            ['domain' => 'cognitive', 'activity' => 'Matches pictures', 'materials_and_procedure' => "MATERIALS: Three pairs of picture cards (e.g., pictures of an apple, orange, banana)\nPROCEDURE: Place one copy of each picture on the table or flat surface. Give the child the other pictures arranged in random order. Demonstrate a matching response (e.g., picture of an apple with another apple) then return the pictures to the child. Say, “Put each picture on the one that is just like it.” Credit if the child can match all the pictures correctly."],
            ['domain' => 'cognitive', 'activity' => 'Sorts based on shapes', 'materials_and_procedure' => "MATERIALS: Four pairs of different shapes that are of the same size and color.\nPROCEDURE: Show the child the shapes. Tell the child, “Put together the ones that are the same.” After the child sorts and groups the shapes, point to the ones with the same shape and ask, “Why did you put these together?” Credit if the child can group the same shapes and say why they are the same (pareho sila, pareho sila ng hugis/shape, puro sila bilog)."],
            ['domain' => 'cognitive', 'activity' => 'Sorts objects based on two attributes (e.g., size and color)', 'materials_and_procedure' => "MATERIALS: Four pairs of the same shape that differ in size and color.\nPROCEDURE: Show the child the shapes. Tell the child, “Put together the ones that are the same”. Credit if the child can sort all the shapes according to size and color."],
            ['domain' => 'cognitive', 'activity' => 'Arranges objects according to size from smallest to biggest', 'materials_and_procedure' => "MATERIALS: Four pieces of graduated squares and four pieces of graduated sized circles\nPROCEDURE: Show the child the first set of squares spread out at random on a table or flat surface. Say, “Here are 4 squares. Look, I can begin with the smallest, then the next big one, until the biggest one.” Demonstrate how to arrange the squares. Then disarrange these and tell the child, “Now you start with the smallest, put the next one and the next big one until the last one.”\nRepeat this procedure using the circles without demonstrating.\nCredit if the child arranges at least one set of shapes in correct order from smallest to biggest. Allow one trial for each set of shapes."],
            ['domain' => 'cognitive', 'activity' => 'Names four to six colors', 'materials_and_procedure' => "MATERIALS: Six papers of different colors\nPROCEDURE: Ask the child, “What color is this?” Credit if the child can name four to six colors correctly."],
            ['domain' => 'cognitive', 'activity' => 'Copies shapes', 'materials_and_procedure' => "MATERIALS: paper and pen/crayon\nPROCEDURE: Let the child copy a circle, triangle, and square after demonstrating how each of this is done."],
            ['domain' => 'cognitive', 'activity' => 'Names 3 animals or vegetables when asked', 'materials_and_procedure' => 'Credit if the child can name 3 animals or vegetables.'],
            ['domain' => 'cognitive', 'activity' => 'States what common household items are used for', 'materials_and_procedure' => 'Credit if he can state the use or function of at least two household items like a bed and a drinking glass.'],
            ['domain' => 'cognitive', 'activity' => 'Can assemble simple puzzles', 'materials_and_procedure' => "MATERIAL: Simple four- to six-piece puzzles\nProcedure: Allow the child to solve the puzzle in 2 minutes. Proceed to the next item after 2 minutes."],
            ['domain' => 'cognitive', 'activity' => 'Demonstrates an understanding of opposites by completing a statement (e.g., “Ang aso ay malaki, ang daga ay ____.”)', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'cognitive', 'activity' => 'Points to left and right sides of body', 'materials_and_procedure' => "PROCEDURE: Sit across the child and ask “Show me your left hand.” Do the same for the following:\nRight hand, left foot, right knee, left shoulder, right eye, right knee, left leg. Credit if the child can correctly point out the left and right side on at least five body parts as requested."],
            ['domain' => 'cognitive', 'activity' => 'Can state what is silly or wrong with pictures (e.g., Ano ang mali sa larawang ito?)', 'materials_and_procedure' => "MATERIALS: Two picture cards depicting activities that have something silly or wrong with them.\nPROCEDURE: Show the pictured scenes to the child one at a time and ask, “What is wrong with this picture?” Credit if the child correctly identifies what made the picture incorrect."],
            ['domain' => 'cognitive', 'activity' => 'Matches upper case letters; and matches lower case letters', 'materials_and_procedure' => "MATERIALS: 2 sets of alphabet cards with upper and lower case letters.\nPROCEDURE: Randomly present 4 pairs of upper case letters. Have the child match these.\nDo the same with 4 pairs of lower case letters.\nCredit if the child can match any 4 pairs, regardless of whether these are upper or lower case.\nNote: The child does not have to know the name of the letters."],

            ['domain' => 'social_emotional', 'activity' => 'Enjoys watching activities of nearby people or animals', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'social_emotional', 'activity' => 'Friendly with strangers but initially may show slight anxiety or shyness', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'social_emotional', 'activity' => 'Plays alone but likes to be near familiar adults or brothers and sisters', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'social_emotional', 'activity' => 'Laughs or squeals aloud in play', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'social_emotional', 'activity' => 'Plays peek-a-boo (bulaga)', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'social_emotional', 'activity' => 'Rolls ball interactively with caregiver/examiner', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'social_emotional', 'activity' => 'Hugs or cuddles toys', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'social_emotional', 'activity' => 'Demonstrates respect for elders using terms like “po” and “opo”', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'social_emotional', 'activity' => 'Shares toys with others', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'social_emotional', 'activity' => 'Imitates adult activities (e.g., cooking, washing)', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'social_emotional', 'activity' => 'Identifies feelings in others', 'materials_and_procedure' => 'Credit if the child can tell when the caregiver is feeling happy, sad, worried, etc. Parental report will suffice.'],
            ['domain' => 'social_emotional', 'activity' => 'Appropriately uses cultural gestures of greeting without much prompting (e.g., mano, bless, kiss, etc.)', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'social_emotional', 'activity' => 'Comforts playmates/siblings in distress', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'social_emotional', 'activity' => 'Persists when faced with a problem or obstacle to his wants', 'materials_and_procedure' => "Credit if the child tries to solve the problem instead of crying when something stands in the way of what he wants (e.g., fastening a box of his treasures with a string if the lid no longer closes).\nParental report will suffice."],
            ['domain' => 'social_emotional', 'activity' => 'Helps with family chores (e.g., wiping tables, watering plants, etc.)', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'social_emotional', 'activity' => 'Curious about environment but knows when to stop asking questions of adults', 'materials_and_procedure' => 'Credit if the child asks questions about things around him but knows when he is being “makulit” about the topic.'],
            ['domain' => 'social_emotional', 'activity' => 'Waits for his turn', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'social_emotional', 'activity' => 'Asks permission to play with toy being used by another', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'social_emotional', 'activity' => 'Defends possessions with determination', 'materials_and_procedure' => "Parental report will suffice.\nCredit if the child tries to hold on to what is his when someone tries to grab this from him."],
            ['domain' => 'social_emotional', 'activity' => 'Plays organized group games fairly (e.g., does not cheat to win)', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'social_emotional', 'activity' => 'Can talk about complex feelings (e.g., anger, sadness, worry) he experiences', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'social_emotional', 'activity' => 'Honors a simple bargain with caregiver (e.g., plays outside only after cleaning/fixing his/her room)', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'social_emotional', 'activity' => 'Watches responsibly over younger siblings/family members', 'materials_and_procedure' => 'Parental report will suffice.'],
            ['domain' => 'social_emotional', 'activity' => 'Cooperates with adults and peers in group situations to minimize quarrels and conflicts', 'materials_and_procedure' => 'Parental report will suffice.'],
        ];

        $counters = [];

        foreach ($checklist as $item) {
            $domain = $item['domain'];

            if (!isset($counters[$domain])) {
                $counters[$domain] = 1;
            }

            EccdChecklistItem::updateOrCreate(
                [
                    'domain'      => $domain,
                    'item_number' => $counters[$domain],
                ],
                [
                    'activity'                => $item['activity'],
                    'materials_and_procedure' => $item['materials_and_procedure'],
                ]
            );

            $counters[$domain]++;
        }

        $total = array_sum(array_map(fn($c) => $c - 1, $counters));

        $this->command->info('ECCD Checklist seeded successfully!');
        $this->command->info('   Total items: ' . $total);
        foreach ($counters as $domain => $count) {
            $this->command->info("   - {$domain}: " . ($count - 1) . ' items');
        }
    }
}
