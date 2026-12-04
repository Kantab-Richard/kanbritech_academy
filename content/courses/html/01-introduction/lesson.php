 <h1>INTRODUCTION TO HTML</h1>

    <p><strong>Subject:</strong> Information and Communication Technology (ICT)</p>
    <p><strong>Topic:</strong> Introduction to HTML</p>
    <p><strong>Sub-topic:</strong> Meaning, Structure, Elements, Web Browsers and History of HTML</p>

    <hr>

    <h2>1. Introduction to HTML</h2>

    <p>
        HTML is one of the most important technologies used in creating websites.
        Every website we visit on the internet uses HTML to organize and display information.
    </p>

    <p>
        For example, when you visit a website, you may see headings, paragraphs,
        pictures, videos, links and tables. HTML provides the basic structure
        that allows these contents to appear on a webpage.
    </p>

    <h2>2. What is HTML?</h2>

    <p>
        HTML stands for <strong>HyperText Markup Language</strong>.
        It is the standard markup language used to create and structure webpages.
    </p>

    <p>HTML tells a web browser how to organize and display information on a webpage.</p>

    <h3>Uses of HTML</h3>

    <ul>
        <li>It creates headings on webpages.</li>
        <li>It creates paragraphs and text content.</li>
        <li>It displays images and videos.</li>
        <li>It creates hyperlinks to other webpages.</li>
        <li>It organizes information into tables and lists.</li>
    </ul>

    <p><strong>Important:</strong> HTML is a markup language, not a programming language.
    It uses tags to describe the structure of content on a webpage.</p>

    <h3>Meaning of HTML</h3>

    <ul>
        <li><strong>H - Hyper:</strong> Refers to the ability to move from one webpage or document to another.</li>
        <li><strong>T - Text:</strong> Refers to written information displayed on a webpage.</li>
        <li><strong>M - Markup:</strong> Refers to the use of tags to identify and organize webpage content.</li>
        <li><strong>L - Language:</strong> Refers to the set of rules used to create webpage structures.</li>
    </ul>

    <hr>

    <h2>3. What is an HTML Tag?</h2>

    <p>
        An HTML tag is a special keyword enclosed in angle brackets (&lt; &gt;)
        that tells a web browser how to organize or display content.
    </p>

    <p>Example:</p>

    <pre><code>&lt;h1&gt;Welcome to My Website&lt;/h1&gt;</code></pre>

    <p>In the example above:</p>

    <ul>
        <li><code>&lt;h1&gt;</code> is the opening tag.</li>
        <li>Welcome to My Website is the content.</li>
        <li><code>&lt;/h1&gt;</code> is the closing tag.</li>
    </ul>

    <h3>Common HTML Tags and Their Functions</h3>

    <table border="1" cellpadding="10">
        <tr>
            <th>HTML Tag</th>
            <th>Function</th>
        </tr>
        <tr>
            <td>&lt;h1&gt;</td>
            <td>Creates a main heading.</td>
        </tr>
        <tr>
            <td>&lt;h2&gt;</td>
            <td>Creates a second-level heading.</td>
        </tr>
        <tr>
            <td>&lt;p&gt;</td>
            <td>Creates a paragraph.</td>
        </tr>
        <tr>
            <td>&lt;br&gt;</td>
            <td>Creates a line break.</td>
        </tr>
        <tr>
            <td>&lt;hr&gt;</td>
            <td>Creates a horizontal line.</td>
        </tr>
        <tr>
            <td>&lt;img&gt;</td>
            <td>Displays an image.</td>
        </tr>
        <tr>
            <td>&lt;a&gt;</td>
            <td>Creates a hyperlink.</td>
        </tr>
        <tr>
            <td>&lt;ul&gt;</td>
            <td>Creates an unordered list.</td>
        </tr>
        <tr>
            <td>&lt;ol&gt;</td>
            <td>Creates an ordered list.</td>
        </tr>
        <tr>
            <td>&lt;li&gt;</td>
            <td>Creates a list item.</td>
        </tr>
    </table>

    <hr>

    <h2>4. What is an HTML Element?</h2>

    <p>
        An HTML element is made up of an opening tag, content and a closing tag.
    </p>

    <p>Example:</p>

    <pre><code>&lt;p&gt;HTML is easy to learn.&lt;/p&gt;</code></pre>

    <p>The complete code above is called an HTML element.</p>

    <h3>Structure of an HTML Element</h3>

    <pre><code>&lt;p&gt;       HTML is easy to learn.       &lt;/p&gt;
 Opening          Content              Closing
  Tag                                      Tag</code></pre>

    <h3>Difference Between HTML Tags and Elements</h3>

    <ul>
        <li>An HTML tag is the keyword enclosed in angle brackets.</li>
        <li>An HTML element includes the opening tag, content and closing tag.</li>
    </ul>

    <h3>Empty HTML Elements</h3>

    <p>
        Some HTML elements do not have closing tags or content.
        They are called empty elements.
    </p>

    <p>Examples:</p>

    <pre><code>&lt;br&gt;
&lt;hr&gt;
&lt;img src="picture.jpg" alt="My picture"&gt;</code></pre>

    <ul>
        <li><code>&lt;br&gt;</code> creates a line break.</li>
        <li><code>&lt;hr&gt;</code> creates a horizontal line.</li>
        <li><code>&lt;img&gt;</code> displays an image.</li>
    </ul>

    <hr>

    <h2>5. A Simple HTML Document</h2>

    <p>
        An HTML document is a file containing HTML codes used to create a webpage.
        A basic HTML document has a standard structure.
    </p>

    <h3>Example</h3>

    <pre><code>&lt;!DOCTYPE html&gt;
&lt;html&gt;
&lt;head&gt;
    &lt;title&gt;My First Website&lt;/title&gt;
&lt;/head&gt;
&lt;body&gt;

    &lt;h1&gt;Welcome to HTML&lt;/h1&gt;
    &lt;p&gt;This is my first webpage.&lt;/p&gt;

&lt;/body&gt;
&lt;/html&gt;</code></pre>

    <h3>Explanation of the HTML Document</h3>

    <ol>
        <li>
            <strong>&lt;!DOCTYPE html&gt;</strong>
            <p>This declaration tells the browser that the document uses HTML5.</p>
        </li>

        <li>
            <strong>&lt;html&gt;</strong>
            <p>This is the root element of an HTML document. All other HTML elements are placed inside it.</p>
        </li>

        <li>
            <strong>&lt;head&gt;</strong>
            <p>This section contains information about the webpage, such as its title and metadata.</p>
        </li>

        <li>
            <strong>&lt;title&gt;</strong>
            <p>This defines the title of the webpage. It appears on the browser tab.</p>
        </li>

        <li>
            <strong>&lt;body&gt;</strong>
            <p>This section contains all the visible content of the webpage, including headings, paragraphs, images and tables.</p>
        </li>

        <li>
            <strong>&lt;h1&gt;</strong>
            <p>This element creates the main heading of a webpage.</p>
        </li>

        <li>
            <strong>&lt;p&gt;</strong>
            <p>This element creates a paragraph of text.</p>
        </li>
    </ol>

    <hr>

    <h2>6. Understanding the Structure of an HTML Page</h2>

    <p>The structure of an HTML page can be represented as follows:</p>

    <pre><code>&lt;html&gt;

    &lt;head&gt;
        &lt;title&gt;Page Title&lt;/title&gt;
    &lt;/head&gt;

    &lt;body&gt;
        &lt;h1&gt;This is a heading&lt;/h1&gt;
        &lt;p&gt;This is a paragraph.&lt;/p&gt;
        &lt;p&gt;This is another paragraph.&lt;/p&gt;
    &lt;/body&gt;

&lt;/html&gt;</code></pre>

    <p>
        <strong>Remember:</strong> The content inside the body element is displayed
        on the webpage, while the content inside the title element appears in the
        browser tab.
    </p>

    <hr>

    <h2>7. What is a Web Browser?</h2>

    <p>
        A web browser is a software application used to access, read and display
        webpages on the internet.
    </p>

    <p>
        A browser reads HTML documents and interprets their tags to display
        the content correctly.
    </p>

    <h3>Examples of Web Browsers</h3>

    <ul>
        <li>Google Chrome</li>
        <li>Microsoft Edge</li>
        <li>Mozilla Firefox</li>
        <li>Apple Safari</li>
        <li>Opera</li>
    </ul>

    <h3>How Does a Browser Work?</h3>

    <ol>
        <li>A user opens a website using a browser.</li>
        <li>The browser receives the website's HTML document.</li>
        <li>The browser reads and interprets the HTML tags.</li>
        <li>The browser displays the webpage to the user.</li>
    </ol>

    <p>
        <strong>Important:</strong> A browser does not normally display HTML tags
        themselves. Instead, it uses the tags to determine how the content should appear.
    </p>

    <hr>

    <h2>8. History and Development of HTML</h2>

    <p>
        HTML was developed to help people create and share documents through
        the World Wide Web.
    </p>

    <p>
        Over the years, HTML has gone through several versions and improvements.
    </p>

    <h3>Timeline of HTML Development</h3>

    <table border="1" cellpadding="10">
        <tr>
            <th>Year</th>
            <th>Development</th>
        </tr>
        <tr>
            <td>1989</td>
            <td>Tim Berners-Lee invented the World Wide Web.</td>
        </tr>
        <tr>
            <td>1991</td>
            <td>Tim Berners-Lee introduced HTML.</td>
        </tr>
        <tr>
            <td>1993</td>
            <td>Dave Raggett drafted HTML+.</td>
        </tr>
        <tr>
            <td>1995</td>
            <td>HTML 2.0 was defined.</td>
        </tr>
        <tr>
            <td>1997</td>
            <td>HTML 3.2 became a recommendation.</td>
        </tr>
        <tr>
            <td>1999</td>
            <td>HTML 4.01 was introduced.</td>
        </tr>
        <tr>
            <td>2000</td>
            <td>XHTML 1.0 was introduced.</td>
        </tr>
        <tr>
            <td>2008</td>
            <td>The first public draft of HTML5 was released.</td>
        </tr>
        <tr>
            <td>2012</td>
            <td>HTML5 Living Standard development continued.</td>
        </tr>
        <tr>
            <td>2014</td>
            <td>HTML5 became a W3C Recommendation.</td>
        </tr>
        <tr>
            <td>2017</td>
            <td>HTML 5.1 and HTML 5.2 recommendations were published.</td>
        </tr>
    </table>

    <p>
        <strong>Note:</strong> Modern HTML continues to develop through the
        WHATWG HTML Living Standard.
    </p>

    <hr>

    <h2>9. Practical Activity: Creating Your First Webpage</h2>

    <p>
        Now that you understand the basic structure of HTML, let us create
        a simple webpage.
    </p>

    <h3>Materials Needed</h3>

    <ul>
        <li>A computer.</li>
        <li>A text editor such as Notepad or Visual Studio Code.</li>
        <li>A web browser such as Google Chrome or Microsoft Edge.</li>
    </ul>

    <h3>Steps</h3>

    <ol>
        <li>Open Notepad or Visual Studio Code.</li>
        <li>Type the following HTML code.</li>
        <li>Save the file as <strong>index.html</strong>.</li>
        <li>Locate the saved file on your computer.</li>
        <li>Double-click the file to open it in a web browser.</li>
    </ol>

    <h3>Practical HTML Code</h3>

    <pre><code>&lt;!DOCTYPE html&gt;
&lt;html lang="en"&gt;
&lt;head&gt;
    &lt;title&gt;My First Webpage&lt;/title&gt;
&lt;/head&gt;

&lt;body&gt;

    &lt;h1&gt;Welcome to My Website&lt;/h1&gt;

    &lt;h2&gt;About Me&lt;/h2&gt;

    &lt;p&gt;My name is Richard.&lt;/p&gt;

    &lt;p&gt;I am learning HTML to become a web developer.&lt;/p&gt;

&lt;/body&gt;
&lt;/html&gt;</code></pre>

    <h3>Expected Browser Output</h3>

    <h1>Welcome to My Website</h1>
    <h2>About Me</h2>
    <p>My name is Richard.</p>
    <p>I am learning HTML to become a web developer.</p>

    <hr>

    <h2>10. Summary</h2>

    <p>
        HTML is the foundation of webpage creation. It helps web developers
        organize and structure information on websites.
    </p>

    <p>Important points to remember:</p>

    <ol>
        <li>HTML stands for HyperText Markup Language.</li>
        <li>HTML is used to create and structure webpages.</li>
        <li>HTML uses tags to identify different types of content.</li>
        <li>An HTML element consists of an opening tag, content and a closing tag, except for empty elements.</li>
        <li>The &lt;html&gt; element is the root element of an HTML document.</li>
        <li>The &lt;head&gt; contains information about the webpage.</li>
        <li>The &lt;body&gt; contains the visible webpage content.</li>
        <li>Web browsers read HTML and display webpages.</li>
        <li>Modern HTML continues to develop as a living standard.</li>
    </ol>

    <hr>

    <h2>11. Class Exercises</h2>

    <h3>A. Answer the Following Questions</h3>

    <ol>
        <li>What is HTML?</li>
        <li>Write the full meaning of HTML.</li>
        <li>State five uses of HTML.</li>
        <li>What is an HTML tag?</li>
        <li>Explain the difference between an HTML tag and an HTML element.</li>
        <li>What is an empty HTML element?</li>
        <li>Mention four examples of web browsers.</li>
        <li>Explain the functions of the &lt;html&gt;, &lt;head&gt; and &lt;body&gt; elements.</li>
        <li>Who invented HTML?</li>
        <li>What is the purpose of a web browser?</li>
    </ol>

    <h3>B. Practical Exercise</h3>

    <p>
        Write an HTML document that displays the following information in a browser:
    </p>

    <ul>
        <li>A heading that says "My School".</li>
        <li>A second heading that says "About My School".</li>
        <li>A paragraph describing your school.</li>
        <li>Your name in another paragraph.</li>
    </ul>

    <h3>C. Fill in the Blanks</h3>

    <ol>
        <li>HTML stands for __________.</li>
        <li>The tag used to create a paragraph is __________.</li>
        <li>The tag used to create the largest heading is __________.</li>
        <li>The visible content of an HTML page is placed inside the __________ element.</li>
        <li>The element used to specify a webpage title is __________.</li>
        <li>HTML was invented by __________.</li>
        <li>An element without a closing tag is commonly called an __________ element.</li>
    </ol>

    <hr>

    <h2>Next Topic</h2>

    <p>
        <strong>HTML Headings, Paragraphs, Text Formatting and HTML Attributes.</strong>
    </p>

    <hr>

<figure>
  <img src="/assets/images/courses/html/introduction/53223958b8d6586149dc3d80c40e109f.png" alt="Describe the important information in this image" style="max-width:100%;height:auto;">
  <figcaption>Optional image caption</figcaption>
</figure>
